<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Payment;
use App\Models\Rental;
use Illuminate\Support\Facades\DB;

/**
 * Regras dos pagamentos: total e mudanças de estado.
 */
class PaymentService
{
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
            $payment = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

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
