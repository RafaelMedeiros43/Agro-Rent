<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Regras dos pagamentos: total e mudanças de estado.
 */
class PaymentService
{
    // Pagamentos que o utilizador pode ver na API: o admin vê todos, o cliente só os seus
    public function listFor(User $user): LengthAwarePaginator
    {
        return Payment::query()
            ->when(! $user->isAdmin(), fn (Builder $query) => $query->whereHas('rentals', $this->visibleTo($user)))
            ->with(['rentals' => $this->visibleTo($user), 'rentals.machine.equipmentModel.category', 'rentals.machine.location'])
            ->latest('issue_date')
            ->paginate(15);
    }

    // "Os meus pagamentos" do cliente
    public function listForClient(User $user): LengthAwarePaginator
    {
        return Payment::query()
            ->whereHas('rentals', fn (Builder $query) => $query->where('user_id', $user->id))
            ->withCount('rentals')
            ->orderByDesc('issue_date')
            ->paginate(10);
    }

    // Lista do admin, com filtro por estado
    public function search(array $filters): LengthAwarePaginator
    {
        return Payment::query()
            ->with('rentals.user')
            ->withCount('rentals')
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->latest('issue_date')
            ->paginate(15)
            ->withQueryString();
    }

    // Junta ao pagamento os alugueres que o utilizador pode ver, com as máquinas
    public function withDetails(Payment $payment, User $user): Payment
    {
        return $payment->load([
            'rentals' => $this->visibleTo($user),
            'rentals.machine.equipmentModel.category',
            'rentals.machine.location',
            'rentals.user',
        ]);
    }

    // Condição aplicada aos alugueres: o cliente só vê os que são dele
    private function visibleTo(User $user): Closure
    {
        return fn ($rentals) => $user->isAdmin() ? $rentals : $rentals->where('user_id', $user->id);
    }

    /**
     * Recalcula o total do pagamento a partir dos seus alugueres:
     * total = Σ(total_price + penalty_price) dos alugueres que não foram rejeitados/cancelados.
     * Se todos os alugueres foram rejeitados/cancelados, o pagamento fica "cancelado" (automático).
     * Chamado sempre que um aluguer do pagamento muda (pedido, rejeição, cancelamento, devolução).
     */
    public function recalculate(Payment $payment): void
    {
        $rentals = $payment->rentals()->get();

        $valid = $rentals->reject(
            fn (Rental $r) => in_array($r->status, [RentalStatus::Rejeitado, RentalStatus::Cancelado])
        );

        $payment->total_amount = round($valid->sum(fn (Rental $r) => $r->total_price + $r->penalty_price), 2);

        if ($rentals->isNotEmpty() && $valid->isEmpty()) {
            $payment->status = PaymentStatus::Cancelado;
        } elseif ($payment->status === PaymentStatus::Pago && $rentals->contains(
            fn (Rental $r) => $r->status === RentalStatus::Pendente
        )) {
            $payment->status = PaymentStatus::Pendente;
        }

        $payment->save();
    }

    public function changeStatus(Payment $payment, PaymentStatus $status): Payment
    {
        return DB::transaction(function () use ($payment, $status) {
            // Lê e bloqueia o pagamento até ao fim da transação (como no RentalService)
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);

            if ($payment->status === PaymentStatus::Cancelado) {
                throw new BusinessRuleException('Não é possível alterar um pagamento cancelado.');
            }

            if ($status === PaymentStatus::Cancelado) {
                throw new BusinessRuleException('O estado cancelado só pode ser definido automaticamente.');
            }

            if ($status === PaymentStatus::Pago && $payment->rentals()->where('status', RentalStatus::Pendente)->exists()) {
                throw new BusinessRuleException('O pagamento só pode ser marcado como pago quando não houver alugueres pendentes.');
            }

            $payment->status = $status;
            $payment->save();

            return $payment;
        });
    }
}
