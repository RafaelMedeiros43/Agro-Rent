<?php

namespace Tests\Unit\Services;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Machine;
use App\Models\Payment;
use App\Models\Rental;
use App\Services\RentalService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private RentalService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-01');
        $this->service = app(RentalService::class);
    }

    public function test_approve_changes_a_free_pending_rental_to_approved(): void
    {
        $rental = $this->rental(RentalStatus::Pendente);

        $this->service->approve($rental);

        $this->assertSame(RentalStatus::Aprovado, $rental->fresh()->status);
    }

    public function test_approve_rechecks_conflicts_before_changing_status(): void
    {
        $rental = $this->rental(RentalStatus::Pendente);
        Rental::factory()->for($rental->machine)->status(RentalStatus::Ativo)
            ->between('2027-01-10', '2027-01-12')->create();

        $this->assertBusinessRule(fn () => $this->service->approve($rental), 'já está alugada');
        $this->assertSame(RentalStatus::Pendente, $rental->fresh()->status);
    }

    public function test_only_pending_rentals_can_be_approved(): void
    {
        $rental = $this->rental(RentalStatus::Aprovado);

        $this->assertBusinessRule(fn () => $this->service->approve($rental), 'pendentes');
    }

    public function test_reject_recalculates_payment_without_rejected_rental(): void
    {
        $rental = $this->rental(RentalStatus::Pendente);
        $otherMachine = Machine::factory()->create(['daily_price' => 20]);
        Rental::factory()->for($otherMachine)->for($rental->payment)
            ->status(RentalStatus::Aprovado)->between('2027-01-20', '2027-01-20')->create();

        $this->service->reject($rental);

        $this->assertSame(RentalStatus::Rejeitado, $rental->fresh()->status);
        $this->assertSame('20.00', $rental->payment->fresh()->total_amount);
        $this->assertSame(PaymentStatus::Pendente, $rental->payment->fresh()->status);
    }

    public function test_only_pending_rentals_can_be_rejected(): void
    {
        $rental = $this->rental(RentalStatus::Ativo);

        $this->assertBusinessRule(fn () => $this->service->reject($rental), 'pendentes');
        $this->assertSame(RentalStatus::Ativo, $rental->fresh()->status);
    }

    public function test_canceling_the_last_pending_rental_cancels_its_payment(): void
    {
        $rental = $this->rental(RentalStatus::Pendente);

        $this->service->cancel($rental);

        $this->assertSame(RentalStatus::Cancelado, $rental->fresh()->status);
        $this->assertSame(PaymentStatus::Cancelado, $rental->payment->fresh()->status);
        $this->assertSame('0.00', $rental->payment->fresh()->total_amount);
    }

    public function test_only_pending_rentals_can_be_canceled(): void
    {
        $rental = $this->rental(RentalStatus::Aprovado);

        $this->assertBusinessRule(fn () => $this->service->cancel($rental), 'pendentes');
        $this->assertSame(RentalStatus::Aprovado, $rental->fresh()->status);
    }

    public function test_pickup_requires_an_approved_rental(): void
    {
        $rental = $this->rental(RentalStatus::Pendente, PaymentStatus::Pago);

        $this->assertBusinessRule(fn () => $this->service->pickup($rental), 'aprovados');
    }

    public function test_pickup_requires_paid_payment_and_succeeds_after_payment(): void
    {
        $rental = $this->rental(RentalStatus::Aprovado);

        $this->assertBusinessRule(fn () => $this->service->pickup($rental), 'pago');
        $this->assertSame(RentalStatus::Aprovado, $rental->fresh()->status);

        $rental->payment->update(['status' => PaymentStatus::Pago]);
        $this->service->pickup($rental->fresh());

        $this->assertSame(RentalStatus::Ativo, $rental->fresh()->status);
    }

    public function test_on_time_return_has_no_penalty_and_keeps_payment_paid(): void
    {
        $rental = $this->rental(RentalStatus::Ativo, PaymentStatus::Pago);

        $this->service->registerReturn($rental, Carbon::parse('2027-01-12'));

        $this->assertSame(RentalStatus::Devolvido, $rental->fresh()->status);
        $this->assertSame('12/01/2027', $rental->fresh()->actual_date_return->format('d/m/Y'));
        $this->assertSame('0.00', $rental->fresh()->penalty_price);
        $this->assertSame(PaymentStatus::Pago, $rental->payment->fresh()->status);
    }

    public function test_late_return_adds_penalty_and_reopens_paid_payment(): void
    {
        $rental = $this->rental(RentalStatus::Ativo, PaymentStatus::Pago);

        $this->service->registerReturn($rental, Carbon::parse('2027-01-15'));

        $this->assertSame(RentalStatus::Devolvido, $rental->fresh()->status);
        $this->assertSame('450.00', $rental->fresh()->penalty_price);
        $this->assertSame('750.00', $rental->payment->fresh()->total_amount);
        $this->assertSame(PaymentStatus::Pendente, $rental->payment->fresh()->status);
        $this->assertStringContainsString('Penalização de 450,00 €', $rental->payment->fresh()->description);
    }

    public function test_only_active_rentals_can_be_returned(): void
    {
        $rental = $this->rental(RentalStatus::Aprovado);

        $this->assertBusinessRule(fn () => $this->service->registerReturn($rental), 'ativos');
        $this->assertSame(RentalStatus::Aprovado, $rental->fresh()->status);
    }

    private function rental(
        RentalStatus $status,
        PaymentStatus $paymentStatus = PaymentStatus::Pendente,
        string $startDate = '2027-01-10',
        string $endDate = '2027-01-12'
    ): Rental {
        $machine = Machine::factory()->create(['daily_price' => 100]);
        $payment = Payment::factory()->status($paymentStatus)->create();

        return Rental::factory()->for($machine)->for($payment)->status($status)
            ->between($startDate, $endDate)->create();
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
