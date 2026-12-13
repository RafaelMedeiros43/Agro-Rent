<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Models\Machine;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use Database\Seeders\RentalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Factories e seeder de alugueres/pagamentos (Elemento C).
 * O seeder usa as máquinas e os utilizadores que já existem (criados pelos seeders do A e do B).
 */
class RentalSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_rental_factory_between_computes_price_and_max_return(): void
    {
        $machine = Machine::factory()->create(['daily_price' => 100]);

        $rental = Rental::factory()->for($machine)->status(RentalStatus::Aprovado)
            ->between('2027-01-10', '2027-01-12')->create()->fresh();

        $this->assertSame(RentalStatus::Aprovado, $rental->status);
        $this->assertSame('300.00', $rental->total_price);           // 3 dias × 100 €
        $this->assertSame('12/01/2027', $rental->max_date_return->format('d/m/Y'));
    }

    public function test_payment_factory_creates_pending_payment(): void
    {
        $this->assertSame(PaymentStatus::Pendente, Payment::factory()->create()->fresh()->status);
    }

    public function test_seeder_produces_consistent_demo_data(): void
    {
        $this->seedRentals();

        // Há alugueres e pagamentos em todos os estados
        foreach (RentalStatus::cases() as $status) {
            $this->assertTrue(Rental::where('status', $status)->exists(), "Falta um aluguer {$status->value}");
        }
        foreach (PaymentStatus::cases() as $status) {
            $this->assertTrue(Payment::where('status', $status)->exists(), "Falta um pagamento {$status->value}");
        }

        // Pelo menos 3 atrasados e 2 devolvidos com penalização
        $this->assertGreaterThanOrEqual(3, Rental::where('status', RentalStatus::Ativo)->whereDate('max_date_return', '<', today())->count());
        $this->assertGreaterThanOrEqual(2, Rental::where('status', RentalStatus::Devolvido)->where('penalty_price', '>', 0)->count());

        // O admin não tem alugueres
        $this->assertSame(0, User::where('email', 'admin@agrorent.test')->first()->rentals()->count());

        // O cliente de demonstração tem alugueres pendente, aprovado, ativo e devolvido
        $demo = User::where('email', 'cliente@agrorent.test')->first();
        foreach ([RentalStatus::Pendente, RentalStatus::Aprovado, RentalStatus::Ativo, RentalStatus::Devolvido] as $status) {
            $this->assertTrue($demo->rentals()->where('status', $status)->exists(), "O cliente demo não tem aluguer {$status->value}");
        }
    }

    public function test_seeded_blocking_rentals_never_overlap(): void
    {
        $this->seedRentals();

        foreach (Machine::all() as $machine) {
            $rentals = $machine->rentals()->blocking()->orderBy('start_date')->get();

            for ($i = 1; $i < $rentals->count(); $i++) {
                $this->assertTrue(
                    $rentals[$i - 1]->end_date->lt($rentals[$i]->start_date),
                    "Alugueres sobrepostos na máquina {$machine->id}"
                );
            }
        }
    }

    public function test_seeded_payments_follow_business_rules(): void
    {
        $this->seedRentals();

        foreach (Payment::with('rentals')->get() as $payment) {
            // Total = Σ(total_price + penalty_price) dos alugueres que não foram rejeitados/cancelados
            $esperado = $payment->rentals
                ->reject(fn (Rental $r) => in_array($r->status, [RentalStatus::Rejeitado, RentalStatus::Cancelado]))
                ->sum(fn (Rental $r) => $r->total_price + $r->penalty_price);
            $this->assertSame(number_format($esperado, 2, '.', ''), $payment->total_amount);

            $estados = $payment->rentals->pluck('status');

            // Pago só sem alugueres pendentes; levantamento (ativo) só com pagamento pago
            if ($payment->status === PaymentStatus::Pago) {
                $this->assertNotContains(RentalStatus::Pendente, $estados);
            }
            if ($estados->contains(RentalStatus::Ativo)) {
                $this->assertSame(PaymentStatus::Pago, $payment->status);
            }
        }
    }

    // Prepara o que os seeders do A e do B criam: máquinas, admin, cliente demo e outros clientes
    private function seedRentals(): void
    {
        Machine::factory()->count(20)->create();
        User::factory()->create(['email' => 'admin@agrorent.test']);
        User::factory()->create(['email' => 'cliente@agrorent.test']);
        User::factory()->count(5)->create();

        $this->seed(RentalSeeder::class);
    }
}
