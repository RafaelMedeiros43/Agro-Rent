<?php

namespace Tests\Feature\Admin;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Models\Machine;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_filters_payments_by_status(): void
    {
        $pending = $this->paymentWithRental(PaymentStatus::Pendente, RentalStatus::Pendente);
        $this->paymentWithRental(PaymentStatus::Falhado, RentalStatus::Aprovado);

        $this->actingAs($this->admin)
            ->get(route('admin.payments.index', ['status' => PaymentStatus::Pendente->value]))
            ->assertOk()
            ->assertViewHas('payments', fn ($payments) => $payments->pluck('id')->all() === [$pending->id]);
    }

    public function test_admin_can_view_payment_and_mark_it_paid(): void
    {
        $payment = $this->paymentWithRental(PaymentStatus::Pendente, RentalStatus::Aprovado);

        $this->actingAs($this->admin)->get(route('admin.payments.show', $payment))->assertOk();

        $this->actingAs($this->admin)
            ->patch(route('admin.payments.status', $payment), ['status' => PaymentStatus::Pago->value])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(PaymentStatus::Pago, $payment->fresh()->status);
    }

    public function test_admin_cannot_mark_payment_paid_while_rentals_are_pending(): void
    {
        $payment = $this->paymentWithRental(PaymentStatus::Pendente, RentalStatus::Pendente);

        $this->actingAs($this->admin)
            ->patch(route('admin.payments.status', $payment), ['status' => PaymentStatus::Pago->value])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(PaymentStatus::Pendente, $payment->fresh()->status);
    }

    public function test_cancelled_status_cannot_be_set_manually(): void
    {
        $payment = $this->paymentWithRental(PaymentStatus::Pendente, RentalStatus::Aprovado);

        $this->actingAs($this->admin)
            ->patch(route('admin.payments.status', $payment), ['status' => PaymentStatus::Cancelado->value])
            ->assertSessionHasErrors('status');

        $this->assertSame(PaymentStatus::Pendente, $payment->fresh()->status);
    }

    public function test_cliente_cannot_manage_payments(): void
    {
        $cliente = User::factory()->cliente()->create();
        $payment = $this->paymentWithRental(PaymentStatus::Pendente, RentalStatus::Pendente);

        $this->actingAs($cliente)->get(route('admin.payments.index'))->assertForbidden();
        $this->actingAs($cliente)->patch(route('admin.payments.status', $payment), ['status' => 'falhado'])->assertForbidden();
    }

    private function paymentWithRental(PaymentStatus $paymentStatus, RentalStatus $rentalStatus): Payment
    {
        $payment = Payment::factory()->status($paymentStatus)->create();
        Rental::factory()
            ->for(Machine::factory())
            ->for($payment)
            ->status($rentalStatus)
            ->between('2027-01-10', '2027-01-12')
            ->create();

        return $payment;
    }
}
