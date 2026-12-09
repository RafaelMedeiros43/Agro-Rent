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

class RentalManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-01');
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_filters_rentals_by_status_overdue_and_customer(): void
    {
        $customer = User::factory()->create(['name' => 'Maria Silva', 'email' => 'maria@example.test']);
        $overdue = $this->rental(RentalStatus::Ativo, $customer, '2026-12-10', '2026-12-12');
        $this->rental(RentalStatus::Ativo, $customer, '2027-01-20', '2027-01-22');
        $this->rental(RentalStatus::Pendente, null, '2026-12-10', '2026-12-12');

        $this->actingAs($this->admin)
            ->get(route('admin.rentals.index', [
                'status' => RentalStatus::Ativo->value,
                'overdue' => 1,
                'search' => 'Maria',
            ]))
            ->assertOk()
            ->assertSee('Maria Silva')
            ->assertSee($overdue->machine->license_plate)
            ->assertDontSee('20/01/2027');
    }

    public function test_admin_can_view_and_update_pending_rental_dates(): void
    {
        $rental = $this->rental(RentalStatus::Pendente);

        $this->actingAs($this->admin)->get(route('admin.rentals.show', $rental))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.rentals.edit', $rental))->assertOk();

        $this->actingAs($this->admin)
            ->put(route('admin.rentals.update', $rental), [
                'start_date' => '2027-01-20',
                'end_date' => '2027-01-23',
            ])
            ->assertRedirect(route('admin.rentals.show', $rental))
            ->assertSessionHas('success');

        $this->assertSame('400.00', $rental->fresh()->total_price);
        $this->assertSame('400.00', $rental->payment->fresh()->total_amount);
    }

    public function test_admin_can_approve_a_pending_rental(): void
    {
        $rental = $this->rental(RentalStatus::Pendente);

        $this->actingAs($this->admin)
            ->patch(route('admin.rentals.approve', $rental))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(RentalStatus::Aprovado, $rental->fresh()->status);
    }

    public function test_admin_can_reject_and_delete_a_terminal_rental(): void
    {
        $rental = $this->rental(RentalStatus::Pendente);

        $this->actingAs($this->admin)
            ->patch(route('admin.rentals.reject', $rental))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(RentalStatus::Rejeitado, $rental->fresh()->status);
        $this->assertSame(PaymentStatus::Cancelado, $rental->payment->fresh()->status);

        $this->actingAs($this->admin)
            ->delete(route('admin.rentals.destroy', $rental))
            ->assertRedirect(route('admin.rentals.index'))
            ->assertSessionHas('success');

        $this->assertModelMissing($rental);
    }

    public function test_admin_can_pick_up_only_after_payment_is_paid(): void
    {
        $rental = $this->rental(RentalStatus::Aprovado);

        $this->actingAs($this->admin)
            ->patch(route('admin.rentals.pickup', $rental))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertSame(RentalStatus::Aprovado, $rental->fresh()->status);

        $rental->payment->update(['status' => PaymentStatus::Pago]);
        $this->actingAs($this->admin)
            ->patch(route('admin.rentals.pickup', $rental))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(RentalStatus::Ativo, $rental->fresh()->status);
    }

    public function test_admin_can_register_a_late_return(): void
    {
        $this->travelTo('2027-01-15');
        $rental = $this->rental(RentalStatus::Ativo);
        $rental->payment->update(['status' => PaymentStatus::Pago]);

        $this->actingAs($this->admin)
            ->patch(route('admin.rentals.return', $rental), ['actual_date_return' => '2027-01-15'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(RentalStatus::Devolvido, $rental->fresh()->status);
        $this->assertSame('450.00', $rental->fresh()->penalty_price);
        $this->assertSame(PaymentStatus::Pendente, $rental->payment->fresh()->status);
    }

    public function test_admin_cannot_register_a_return_before_rental_start(): void
    {
        $rental = $this->rental(RentalStatus::Ativo);

        $this->actingAs($this->admin)
            ->patch(route('admin.rentals.return', $rental), ['actual_date_return' => '2027-01-09'])
            ->assertSessionHasErrors('actual_date_return');

        $this->assertSame(RentalStatus::Ativo, $rental->fresh()->status);
    }

    public function test_only_pending_rentals_can_be_edited(): void
    {
        $rental = $this->rental(RentalStatus::Aprovado);

        $this->actingAs($this->admin)->get(route('admin.rentals.edit', $rental))->assertForbidden();
    }

    public function test_admin_cannot_delete_a_non_terminal_rental(): void
    {
        $rental = $this->rental(RentalStatus::Pendente);

        $this->actingAs($this->admin)
            ->delete(route('admin.rentals.destroy', $rental))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertModelExists($rental);
    }

    public function test_cliente_cannot_manage_rentals(): void
    {
        $cliente = User::factory()->cliente()->create();
        $rental = $this->rental(RentalStatus::Pendente);

        $this->actingAs($cliente)->get(route('admin.rentals.index'))->assertForbidden();
        $this->actingAs($cliente)->patch(route('admin.rentals.approve', $rental))->assertForbidden();
    }

    private function rental(
        RentalStatus $status,
        ?User $user = null,
        string $start = '2027-01-10',
        string $end = '2027-01-12',
    ): Rental {
        $machine = Machine::factory()->create(['daily_price' => 100]);
        $payment = Payment::factory()->status(PaymentStatus::Pendente)->create();
        $factory = Rental::factory()
            ->for($machine)
            ->for($payment)
            ->status($status)
            ->between($start, $end);

        if ($user) {
            $factory = $factory->for($user);
        }

        return $factory->create();
    }
}
