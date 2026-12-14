<?php

namespace Tests\Feature\Api;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Models\Machine;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-01');
    }

    public function test_client_submits_a_rental_request_for_multiple_machines(): void
    {
        $client = User::factory()->cliente()->create();
        $firstMachine = Machine::factory()->create(['daily_price' => 100]);
        $secondMachine = Machine::factory()->create(['daily_price' => 50]);

        $this->actingAs($client, 'sanctum')
            ->postJson('/api/v1/rentals', [
                'items' => [
                    ['machine_id' => $firstMachine->id, 'start_date' => '2027-01-10', 'end_date' => '2027-01-11'],
                    ['machine_id' => $secondMachine->id, 'start_date' => '2027-01-10', 'end_date' => '2027-01-10'],
                ],
            ])
            ->assertCreated()
            ->assertJsonPath('data.status.value', PaymentStatus::Pendente->value)
            ->assertJsonPath('data.total_amount', '250.00')
            ->assertJsonCount(2, 'data.rentals')
            ->assertJsonPath('data.rentals.0.status.value', RentalStatus::Pendente->value);
    }

    public function test_conflicting_rental_request_returns_422(): void
    {
        $client = User::factory()->cliente()->create();
        $machine = Machine::factory()->create();
        Rental::factory()->for($machine)->status(RentalStatus::Ativo)->between('2027-01-10', '2027-01-12')->create();

        $this->actingAs($client, 'sanctum')
            ->postJson('/api/v1/rentals', [
                'items' => [
                    ['machine_id' => $machine->id, 'start_date' => '2027-01-11', 'end_date' => '2027-01-13'],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonPath('message', $machine->display_name.': A máquina já está alugada entre 10/01/2027 e 12/01/2027.');
    }

    public function test_client_lists_only_their_own_rentals(): void
    {
        $client = User::factory()->cliente()->create();
        $ownRental = $this->rentalFor($client);
        $this->rentalFor(User::factory()->cliente()->create());

        $this->actingAs($client, 'sanctum')
            ->getJson('/api/v1/rentals')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownRental->id);
    }

    public function test_api_client_cannot_view_another_clients_rental(): void
    {
        $client = User::factory()->cliente()->create();
        $otherRental = $this->rentalFor(User::factory()->cliente()->create());

        $this->actingAs($client, 'sanctum')
            ->getJson("/api/v1/rentals/{$otherRental->id}")
            ->assertForbidden();
    }

    public function test_admin_approves_a_rental_via_api(): void
    {
        $admin = User::factory()->admin()->create();
        $rental = $this->rentalFor(User::factory()->cliente()->create());

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/rentals/{$rental->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.status.value', RentalStatus::Aprovado->value);
    }

    public function test_client_cancels_their_own_pending_rental(): void
    {
        $client = User::factory()->cliente()->create();
        $rental = $this->rentalFor($client);

        $this->actingAs($client, 'sanctum')
            ->postJson("/api/v1/rentals/{$rental->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status.value', RentalStatus::Cancelado->value);
    }

    public function test_admin_updates_the_dates_of_a_pending_rental_via_api(): void
    {
        $admin = User::factory()->admin()->create();
        $rental = $this->rentalFor(User::factory()->cliente()->create());
        $rental->machine->update(['daily_price' => 100]);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/rentals/{$rental->id}", ['start_date' => '2027-02-01', 'end_date' => '2027-02-02'])
            ->assertOk()
            ->assertJsonPath('data.start_date', '2027-02-01')
            ->assertJsonPath('data.max_date_return', '2027-02-02')
            ->assertJsonPath('data.total_price', '200.00');

        $this->assertSame('200.00', $rental->payment->fresh()->total_amount);
    }

    public function test_api_update_of_a_non_pending_rental_returns_422(): void
    {
        $admin = User::factory()->admin()->create();
        $rental = $this->rentalFor(User::factory()->cliente()->create());
        $rental->update(['status' => RentalStatus::Aprovado]);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/rentals/{$rental->id}", ['start_date' => '2027-02-01', 'end_date' => '2027-02-02'])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Só é possível editar as datas de um aluguer pendente.');
    }

    public function test_admin_deletes_a_cancelled_rental_via_api(): void
    {
        $admin = User::factory()->admin()->create();
        $rental = $this->rentalFor(User::factory()->cliente()->create());
        $rental->update(['status' => RentalStatus::Cancelado]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/rentals/{$rental->id}")
            ->assertNoContent();

        $this->assertModelMissing($rental);
    }

    public function test_api_delete_of_a_pending_rental_returns_422(): void
    {
        $admin = User::factory()->admin()->create();
        $rental = $this->rentalFor(User::factory()->cliente()->create());

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/rentals/{$rental->id}")
            ->assertUnprocessable();

        $this->assertModelExists($rental);
    }

    public function test_cliente_cannot_update_or_delete_a_rental_via_api(): void
    {
        $client = User::factory()->cliente()->create();
        $rental = $this->rentalFor($client);

        $this->actingAs($client, 'sanctum')
            ->putJson("/api/v1/rentals/{$rental->id}", ['start_date' => '2027-02-01', 'end_date' => '2027-02-02'])
            ->assertForbidden();

        $this->actingAs($client, 'sanctum')
            ->deleteJson("/api/v1/rentals/{$rental->id}")
            ->assertForbidden();
    }

    private function rentalFor(User $user): Rental
    {
        return Rental::factory()
            ->for(Machine::factory())
            ->for(Payment::factory()->status(PaymentStatus::Pendente))
            ->for($user)
            ->status(RentalStatus::Pendente)
            ->between('2027-01-10', '2027-01-12')
            ->create();
    }
}
