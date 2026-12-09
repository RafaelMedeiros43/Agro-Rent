<?php

namespace Tests\Unit\Services;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Exceptions\BusinessRuleException;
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

    public function test_recalculate_moves_paid_payment_back_to_pending_if_a_rental_is_pending(): void
    {
        $payment = $this->paymentWith(RentalStatus::Pendente, RentalStatus::Aprovado);
        $payment->update(['status' => PaymentStatus::Pago]);

        app(PaymentService::class)->recalculate($payment);

        $this->assertSame(PaymentStatus::Pendente, $payment->fresh()->status);
    }

    public function test_payment_cannot_be_marked_paid_while_rentals_are_pending(): void
    {
        $payment = $this->paymentWith(RentalStatus::Pendente, RentalStatus::Aprovado);

        $this->assertBusinessRule(
            fn () => app(PaymentService::class)->changeStatus($payment, PaymentStatus::Pago),
            'alugueres pendentes'
        );
        $this->assertSame(PaymentStatus::Pendente, $payment->fresh()->status);
    }

    public function test_payment_can_be_marked_paid_when_no_rentals_are_pending(): void
    {
        $payment = $this->paymentWith(RentalStatus::Aprovado, RentalStatus::Ativo);

        app(PaymentService::class)->changeStatus($payment, PaymentStatus::Pago);

        $this->assertSame(PaymentStatus::Pago, $payment->fresh()->status);
    }

    public function test_cancelled_status_can_only_be_set_automatically(): void
    {
        $payment = $this->paymentWith(RentalStatus::Pendente, RentalStatus::Aprovado);

        $this->assertBusinessRule(
            fn () => app(PaymentService::class)->changeStatus($payment, PaymentStatus::Cancelado),
            'automaticamente'
        );
        $this->assertSame(PaymentStatus::Pendente, $payment->fresh()->status);
    }

    public function test_failed_payment_does_not_change_rental_statuses(): void
    {
        $payment = $this->paymentWith(RentalStatus::Pendente, RentalStatus::Aprovado);

        app(PaymentService::class)->changeStatus($payment, PaymentStatus::Falhado);

        $this->assertSame(PaymentStatus::Falhado, $payment->fresh()->status);
        $this->assertEqualsCanonicalizing(
            [RentalStatus::Pendente, RentalStatus::Aprovado],
            $payment->rentals()->pluck('status')->all()
        );
    }

    private function assertBusinessRule(callable $action, string $message): void
    {
        try {
            $action();
            $this->fail('Devia ter lançado BusinessRuleException.');
        } catch (BusinessRuleException $exception) {
            $this->assertStringContainsString($message, $exception->getMessage());
        }
    }
}
