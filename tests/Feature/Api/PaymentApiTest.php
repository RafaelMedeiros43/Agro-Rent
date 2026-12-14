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

class PaymentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_clients_list_only_their_own_payments_and_admins_list_all(): void
    {
        $client = User::factory()->cliente()->create();
        $ownPayment = $this->paymentFor($client);
        $this->paymentFor(User::factory()->cliente()->create());
        $admin = User::factory()->admin()->create();

        $this->actingAs($client, 'sanctum')
            ->getJson('/api/v1/payments')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownPayment->id);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/payments')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_client_cannot_view_another_clients_payment(): void
    {
        $client = User::factory()->cliente()->create();
        $otherPayment = $this->paymentFor(User::factory()->cliente()->create());

        $this->actingAs($client, 'sanctum')
            ->getJson("/api/v1/payments/{$otherPayment->id}")
            ->assertForbidden();
    }

    public function test_admin_updates_payment_status_via_api(): void
    {
        $admin = User::factory()->admin()->create();
        $payment = $this->paymentFor(User::factory()->cliente()->create(), RentalStatus::Aprovado);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/payments/{$payment->id}/status", ['status' => PaymentStatus::Pago->value])
            ->assertOk()
            ->assertJsonPath('data.status.value', PaymentStatus::Pago->value);
    }

    public function test_payment_cannot_be_marked_paid_while_a_rental_is_pending(): void
    {
        $admin = User::factory()->admin()->create();
        $payment = $this->paymentFor(User::factory()->cliente()->create(), RentalStatus::Pendente);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/payments/{$payment->id}/status", ['status' => PaymentStatus::Pago->value])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'O pagamento só pode ser marcado como pago quando não houver alugueres pendentes.');
    }

    public function test_cliente_cannot_update_payment_status(): void
    {
        $client = User::factory()->cliente()->create();
        $payment = $this->paymentFor($client, RentalStatus::Aprovado);

        $this->actingAs($client, 'sanctum')
            ->patchJson("/api/v1/payments/{$payment->id}/status", ['status' => PaymentStatus::Falhado->value])
            ->assertForbidden();
    }

    private function paymentFor(User $user, RentalStatus $rentalStatus = RentalStatus::Pendente): Payment
    {
        $payment = Payment::factory()->status(PaymentStatus::Pendente)->create();
        Rental::factory()
            ->for(Machine::factory())
            ->for($payment)
            ->for($user)
            ->status($rentalStatus)
            ->between('2027-01-10', '2027-01-12')
            ->create();

        return $payment;
    }
}
