<?php

namespace Database\Factories;

use App\Enums\RentalStatus;
use App\Models\Machine;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Uso: Rental::factory()->for($machine)->status(RentalStatus::Aprovado)->between('2027-01-10', '2027-01-12')->create()
 *
 * @extends Factory<Rental>
 */
class RentalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'machine_id' => Machine::factory(),
            'user_id' => User::factory(),
            'payment_id' => Payment::factory(),
            'start_date' => today()->addDays(7)->toDateString(),
            'end_date' => today()->addDays(9)->toDateString(),
            'status' => RentalStatus::Pendente,
            // Calculados a partir das datas finais (depois de between() e de for($machine))
            'max_date_return' => fn (array $a) => $a['end_date'],
            'total_price' => fn (array $a) => $this->priceFor($a['machine_id'], $a['start_date'], $a['end_date']),
            'penalty_price' => 0,
        ];
    }

    public function status(RentalStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }

    public function between(string $start, string $end): static
    {
        return $this->state(fn () => ['start_date' => $start, 'end_date' => $end]);
    }

    // Dias (inclusivos) × preço diário da máquina
    private function priceFor(int $machineId, string $start, string $end): string
    {
        $days = Carbon::parse($start)->diffInDays(Carbon::parse($end)) + 1;

        return number_format($days * Machine::find($machineId)->daily_price, 2, '.', '');
    }
}
