<?php

namespace Tests\Unit\Services;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Models\Machine;
use App\Models\Payment;
use App\Models\Rental;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Total e estado automático do pagamento.
 */
class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    // Pagamento com dois alugueres: 300 € (3 dias × 100) e 100 € (1 dia × 100)
    private function paymentWith(RentalStatus $first, RentalStatus $second): Payment
    {
        $payment = Payment::factory()->create();
        $machine = Machine::factory()->create(['daily_price' => 100]);

        Rental::factory()->for($machine)->for($payment)->status($first)->between('2027-01-10', '2027-01-12')->create();
        Rental::factory()->for($machine)->for($payment)->status($second)->between('2027-01-20', '2027-01-20')
            ->create(['penalty_price' => 50]);

        return $payment;
    }

    public function test_recalculate_sums_price_and_penalty(): void
    {
        $payment = $this->paymentWith(RentalStatus::Pendente, RentalStatus::Pendente);

        app(PaymentService::class)->recalculate($payment);

        $this->assertSame('450.00', $payment->fresh()->total_amount); // 300 + (100 + 50)
    }

    public function test_recalculate_ignores_rejected_and_cancelled(): void
    {
        $payment = $this->paymentWith(RentalStatus::Pendente, RentalStatus::Rejeitado);

        app(PaymentService::class)->recalculate($payment);

        $this->assertSame('300.00', $payment->fresh()->total_amount);
        $this->assertSame(PaymentStatus::Pendente, $payment->fresh()->status);
    }

    public function test_recalculate_cancels_payment_when_all_rentals_are_rejected_or_cancelled(): void
    {
        $payment = $this->paymentWith(RentalStatus::Rejeitado, RentalStatus::Cancelado);

        app(PaymentService::class)->recalculate($payment);

        $this->assertSame('0.00', $payment->fresh()->total_amount);
        $this->assertSame(PaymentStatus::Cancelado, $payment->fresh()->status);
    }
}
