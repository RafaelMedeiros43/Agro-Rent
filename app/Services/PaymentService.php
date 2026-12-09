<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Models\Payment;
use App\Models\Rental;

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
        }

        $payment->save();
    }
}
