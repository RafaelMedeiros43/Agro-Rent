<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Machine;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use App\Support\Format;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Regras de negócio dos alugueres (preço, pedido do carrinho, ciclo de vida).
 * Usado pelos controllers web e da API, para não repetir código.
 */
class RentalService
{
    // O Laravel injeta os outros serviços automaticamente
    public function __construct(
        private AvailabilityService $availability,
        private PaymentService $payments,
    ) {}

    // Alugueres que o utilizador pode ver na API: o admin vê todos, o cliente só os seus
    public function listFor(User $user): LengthAwarePaginator
    {
        return Rental::query()
            ->with(['machine.equipmentModel.category', 'machine.location'])
            ->when(! $user->isAdmin(), fn (Builder $query) => $query->where('user_id', $user->id))
            ->latest()
            ->paginate(15);
    }

    // "Os meus alugueres" do cliente
    public function listForClient(User $user): LengthAwarePaginator
    {
        return $user->rentals()
            ->with(['machine.equipmentModel.category', 'machine.location', 'payment'])
            ->latest()
            ->paginate(10);
    }

    // Lista do admin, com filtros por estado, atraso e nome ou email do cliente
    public function search(array $filters, bool $overdue): LengthAwarePaginator
    {
        return Rental::query()
            ->with(['machine.equipmentModel.category', 'machine.location', 'user', 'payment'])
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($overdue, fn (Builder $query) => $query
                ->where('status', RentalStatus::Ativo)
                ->whereDate('max_date_return', '<', today()))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->whereHas(
                'user',
                fn (Builder $users) => $users->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
            ))
            ->latest()
            ->paginate(15)
            ->withQueryString();
    }

    // Junta ao aluguer os dados relacionados que as páginas e a API mostram
    public function withDetails(Rental $rental): Rental
    {
        return $rental->load(['machine.equipmentModel.category', 'machine.location', 'user', 'payment']);
    }

    // Número de dias do aluguer, incluindo o dia de início e o de fim (10 a 12 = 3 dias)
    public function days(CarbonInterface $start, CarbonInterface $end): int
    {
        return (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1;
    }

    // Preço do aluguer = dias × preço diário da máquina (texto com 2 casas, ex.: "300.00")
    public function priceFor(Machine $machine, CarbonInterface $start, CarbonInterface $end): string
    {
        return number_format($this->days($start, $end) * (float) $machine->daily_price, 2, '.', '');
    }

    // Pendente → aprovado, se a máquina continuar livre
    public function approve(Rental $rental): Rental
    {
        return DB::transaction(function () use ($rental) {
            $machine = $this->lockMachine($rental);
            $rental = $this->lockRental($rental);

            if ($rental->status !== RentalStatus::Pendente) {
                throw new BusinessRuleException('Só é possível aprovar alugueres pendentes.');
            }

            $conflict = $this->availability->conflictFor(
                $machine,
                $rental->start_date,
                $rental->end_date,
                $rental->id
            );

            if ($conflict) {
                throw new BusinessRuleException($machine->display_name.': '.$conflict);
            }

            $rental->status = RentalStatus::Aprovado;
            $rental->save();

            return $rental;
        });
    }

    // Pendente → rejeitado (admin)
    public function reject(Rental $rental): Rental
    {
        return $this->changePendingStatus($rental, RentalStatus::Rejeitado, 'rejeitar');
    }

    // Pendente → cancelado (cliente)
    public function cancel(Rental $rental): Rental
    {
        return $this->changePendingStatus($rental, RentalStatus::Cancelado, 'cancelar');
    }

    // Aprovado → ativo, só com o pagamento pago
    public function pickup(Rental $rental): Rental
    {
        return DB::transaction(function () use ($rental) {
            $rental = $this->lockRental($rental);

            if ($rental->status !== RentalStatus::Aprovado) {
                throw new BusinessRuleException('Só é possível levantar alugueres aprovados.');
            }

            $payment = $this->lockPayment($rental);

            if ($payment->status !== PaymentStatus::Pago) {
                throw new BusinessRuleException('O pagamento tem de estar pago antes do levantamento.');
            }

            $rental->status = RentalStatus::Ativo;
            $rental->save();

            return $rental;
        });
    }

    // Ativo → devolvido; se houver atraso, junta a penalização ao pagamento
    public function registerReturn(Rental $rental, ?CarbonInterface $actualDateReturn = null): Rental
    {
        $returnDate = Carbon::parse($actualDateReturn ?? today())->startOfDay();

        return DB::transaction(function () use ($rental, $returnDate) {
            $rental = $this->lockRental($rental);

            if ($rental->status !== RentalStatus::Ativo) {
                throw new BusinessRuleException('Só é possível registar a devolução de alugueres ativos.');
            }

            if ($returnDate->lt(Carbon::parse($rental->start_date)->startOfDay())) {
                throw new BusinessRuleException('A data de devolução não pode ser anterior ao início do aluguer.');
            }

            $payment = $this->lockPayment($rental);
            $wasPaid = $payment->status === PaymentStatus::Pago;
            $penalty = $this->penaltyFor($rental, $returnDate);

            $rental->actual_date_return = $returnDate;
            $rental->penalty_price = $penalty;
            $rental->status = RentalStatus::Devolvido;
            $rental->save();

            if ((float) $penalty > 0) {
                $reason = 'Penalização de '.Format::money($penalty).' por atraso na devolução do aluguer #'.$rental->id.'.';
                $payment->description = trim(($payment->description ? $payment->description.' | ' : '').$reason);

                if ($wasPaid) {
                    $payment->status = PaymentStatus::Pendente;
                }

                $payment->save();
            }

            $this->payments->recalculate($payment);

            return $rental;
        });
    }

    // Penalização = preço diário × dias de atraso × 1,5
    public function penaltyFor(Rental $rental, CarbonInterface $actualDateReturn): string
    {
        $dueDate = Carbon::parse($rental->max_date_return)->startOfDay();
        $returnDate = Carbon::parse($actualDateReturn)->startOfDay();
        $lateDays = max(0, (int) $dueDate->diffInDays($returnDate, false));
        $dailyPrice = (float) $rental->total_price / $this->days($rental->start_date, $rental->end_date);

        return number_format($dailyPrice * $lateDays * 1.5, 2, '.', '');
    }

    /**
     * Submete o carrinho (RF10): cria 1 pagamento pendente + 1 aluguer pendente por máquina.
     * $items = [['machine_id' => 1, 'start_date' => '2027-01-10', 'end_date' => '2027-01-12'], ...]
     * Se algum item for inválido, lança BusinessRuleException e não grava nada (transação).
     */
    public function submitCart(User $user, array $items): Payment
    {
        if (empty($items)) {
            throw new BusinessRuleException('O carrinho está vazio.');
        }

        return DB::transaction(function () use ($user, $items) {
            // Bloqueia as máquinas do pedido até ao fim da transação (como no joinEvent das aulas):
            // um pedido feito ao mesmo tempo para a mesma máquina espera e depois vê este.
            $machines = Machine::whereIn('id', array_column($items, 'machine_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // 1. Validar todos os itens antes de gravar
            $valid = [];
            foreach ($items as $item) {
                $machine = $machines->get($item['machine_id']);
                if (! $machine) {
                    throw new BusinessRuleException('A máquina escolhida não existe.');
                }

                $start = Carbon::parse($item['start_date'])->startOfDay();
                $end = Carbon::parse($item['end_date'])->startOfDay();

                $error = $this->itemError($machine, $start, $end, $valid);
                if ($error) {
                    throw new BusinessRuleException($machine->display_name.': '.$error);
                }

                $valid[] = ['machine' => $machine, 'start' => $start, 'end' => $end];
            }

            // 2. Gravar o pagamento e os alugueres
            $payment = Payment::create([
                'issue_date' => today(),
                'total_amount' => 0,
                'status' => PaymentStatus::Pendente,
                'description' => 'Pedido de '.count($valid).' máquina(s)',
            ]);

            foreach ($valid as $v) {
                $payment->rentals()->create([
                    'machine_id' => $v['machine']->id,
                    'user_id' => $user->id,
                    'start_date' => $v['start'],
                    'end_date' => $v['end'],
                    'max_date_return' => $v['end'],
                    'total_price' => $this->priceFor($v['machine'], $v['start'], $v['end']),
                    'status' => RentalStatus::Pendente,
                ]);
            }

            // 3. Total do pagamento
            $this->payments->recalculate($payment);

            return $payment;
        });
    }

    // Muda as datas de um aluguer pendente e volta a calcular o preço
    public function updateDates(Rental $rental, CarbonInterface $start, CarbonInterface $end): Rental
    {
        return DB::transaction(function () use ($rental, $start, $end) {
            $machine = $this->lockMachine($rental);
            $rental = $this->lockRental($rental);

            if ($rental->status !== RentalStatus::Pendente) {
                throw new BusinessRuleException('Só é possível editar as datas de um aluguer pendente.');
            }

            $start = Carbon::parse($start)->startOfDay();
            $end = Carbon::parse($end)->startOfDay();
            $error = $this->itemError($machine, $start, $end, [], $rental->id);
            if ($error !== null) {
                throw new BusinessRuleException($machine->display_name.': '.$error);
            }

            $payment = $this->lockPayment($rental);
            $rental->start_date = $start;
            $rental->end_date = $end;
            $rental->max_date_return = $end;
            $rental->total_price = $this->priceFor($machine, $start, $end);
            $rental->save();

            $this->payments->recalculate($payment);

            return $rental;
        });
    }

    // Apaga um aluguer rejeitado ou cancelado (e o pagamento, se ficar vazio)
    public function delete(Rental $rental): void
    {
        DB::transaction(function () use ($rental): void {
            $rental = $this->lockRental($rental);

            if (! in_array($rental->status, [RentalStatus::Rejeitado, RentalStatus::Cancelado], true)) {
                throw new BusinessRuleException('Só é possível apagar alugueres rejeitados ou cancelados.');
            }

            $payment = $this->lockPayment($rental);
            $rental->delete();

            if (! $payment->rentals()->exists()) {
                $payment->delete();

                return;
            }

            $this->payments->recalculate($payment);
        });
    }

    /**
     * Mensagem de erro de um item do carrinho, ou null se estiver bem.
     * $previous = itens do mesmo carrinho já validados (a mesma máquina não pode repetir datas).
     */
    private function itemError(
        Machine $machine,
        CarbonInterface $start,
        CarbonInterface $end,
        array $previous,
        ?int $ignoreRentalId = null,
    ): ?string {
        if ($end->lt($start)) {
            return 'A data de fim tem de ser igual ou posterior à data de início.';
        }

        if ($start->lt(today())) {
            return 'A data de início não pode ser anterior a hoje.';
        }

        $conflict = $this->availability->conflictFor($machine, $start, $end, $ignoreRentalId);
        if ($conflict) {
            return $conflict;
        }

        foreach ($previous as $p) {
            if ($p['machine']->is($machine) && $p['start']->lte($end) && $p['end']->gte($start)) {
                return 'A máquina aparece no carrinho com datas sobrepostas.';
            }
        }

        return null;
    }

    private function changePendingStatus(Rental $rental, RentalStatus $status, string $action): Rental
    {
        return DB::transaction(function () use ($rental, $status, $action) {
            $rental = $this->lockRental($rental);

            if ($rental->status !== RentalStatus::Pendente) {
                throw new BusinessRuleException("Só é possível {$action} alugueres pendentes.");
            }

            $payment = $this->lockPayment($rental);
            $rental->status = $status;
            $rental->save();

            $this->payments->recalculate($payment);

            return $rental;
        });
    }

    // Os três métodos seguintes leem o registo e bloqueiam-no até ao fim da transação,
    // para dois pedidos ao mesmo tempo não o alterarem em simultâneo
    private function lockRental(Rental $rental): Rental
    {
        return Rental::lockForUpdate()->findOrFail($rental->id);
    }

    private function lockPayment(Rental $rental): Payment
    {
        return Payment::lockForUpdate()->findOrFail($rental->payment_id);
    }

    private function lockMachine(Rental $rental): Machine
    {
        return Machine::lockForUpdate()->findOrFail($rental->machine_id);
    }
}
