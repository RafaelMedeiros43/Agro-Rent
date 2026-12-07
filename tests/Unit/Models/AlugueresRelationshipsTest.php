<?php

namespace Tests\Unit\Models;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Models\Machine;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tabelas payments e rentals: relações Eloquent, casts e scopes (Elemento C).
 */
class AlugueresRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    // Cria um pagamento pendente de 0 € (o total é calculado mais tarde pelo PaymentService)
    private function makePayment(): Payment
    {
        return Payment::create([
            'issue_date' => '2027-01-01',
            'total_amount' => 0,
            'status' => PaymentStatus::Pendente,
            'description' => 'Pedido de teste',
        ]);
    }

    // Cria um aluguer de 10 a 12/01/2027 (3 dias a 100 €)
    private function makeRental(Machine $machine, User $user, Payment $payment, RentalStatus $status = RentalStatus::Pendente): Rental
    {
        return Rental::create([
            'machine_id' => $machine->id,
            'user_id' => $user->id,
            'payment_id' => $payment->id,
            'start_date' => '2027-01-10',
            'end_date' => '2027-01-12',
            'max_date_return' => '2027-01-12',
            'total_price' => 300,
            'status' => $status,
        ]);
    }

    public function test_payment_has_many_rentals_and_rental_belongs_to_user(): void
    {
        $user = User::factory()->create();
        $payment = $this->makePayment();
        $rental = $this->makeRental(Machine::factory()->create(), $user, $payment);
        $this->makeRental(Machine::factory()->create(), $user, $payment);

        $this->assertSame(2, $payment->rentals()->count());
        $this->assertTrue($rental->user->is($user));
        $this->assertTrue($rental->payment->is($payment));
    }

    public function test_machine_and_user_have_many_rentals(): void
    {
        $user = User::factory()->create();
        $machine = Machine::factory()->create();
        $rental = $this->makeRental($machine, $user, $this->makePayment());

        $this->assertTrue($rental->machine->is($machine));
        $this->assertTrue($machine->rentals()->first()->is($rental));
        $this->assertTrue($user->rentals()->first()->is($rental));
    }

    public function test_rental_casts(): void
    {
        $rental = $this->makeRental(Machine::factory()->create(), User::factory()->create(), $this->makePayment())->fresh();

        $this->assertSame(RentalStatus::Pendente, $rental->status);
        $this->assertSame('12/01/2027', $rental->max_date_return->format('d/m/Y'));
        $this->assertNull($rental->actual_date_return);
        $this->assertSame('300.00', $rental->total_price);
        $this->assertSame('0.00', $rental->penalty_price); // por omissão não há penalização
    }

    public function test_payment_casts(): void
    {
        $payment = $this->makePayment()->fresh();

        $this->assertSame(PaymentStatus::Pendente, $payment->status);
        $this->assertSame('01/01/2027', $payment->issue_date->format('d/m/Y'));
        $this->assertSame('0.00', $payment->total_amount);
    }

    // Só os alugueres aprovados ou ativos ocupam a máquina
    public function test_blocking_scope_only_includes_approved_and_active(): void
    {
        $user = User::factory()->create();
        $machine = Machine::factory()->create();
        $payment = $this->makePayment();

        foreach (RentalStatus::cases() as $status) {
            $this->makeRental($machine, $user, $payment, $status);
        }

        $estados = Rental::blocking()->get()->map(fn (Rental $r) => $r->status)->all();

        $this->assertEqualsCanonicalizing([RentalStatus::Aprovado, RentalStatus::Ativo], $estados);
    }

    public function test_payment_belongs_to_user_of_its_rentals(): void
    {
        $dono = User::factory()->create();
        $outro = User::factory()->create();
        $payment = $this->makePayment();
        $this->makeRental(Machine::factory()->create(), $dono, $payment);

        $this->assertTrue($payment->belongsToUser($dono));
        $this->assertFalse($payment->belongsToUser($outro));
    }
}
