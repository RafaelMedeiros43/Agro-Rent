<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Machine;
use App\Models\Payment;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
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

    /**
     * Mensagem de erro de um item do carrinho, ou null se estiver bem.
     * $previous = itens do mesmo carrinho já validados (a mesma máquina não pode repetir datas).
     */
    private function itemError(Machine $machine, CarbonInterface $start, CarbonInterface $end, array $previous): ?string
    {
        if ($end->lt($start)) {
            return 'A data de fim tem de ser igual ou posterior à data de início.';
        }

        if ($start->lt(today())) {
            return 'A data de início não pode ser anterior a hoje.';
        }

        $conflict = $this->availability->conflictFor($machine, $start, $end);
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
}
