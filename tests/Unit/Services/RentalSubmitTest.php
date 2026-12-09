<?php

namespace Tests\Unit\Services;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Machine;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use App\Services\RentalService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RentalSubmitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-01');
    }

    // Os dias contam-se incluindo o primeiro e o último (10 a 12 = 3 dias)
    public function test_days_are_inclusive(): void
    {
        $service = app(RentalService::class);

        $this->assertSame(3, $service->days(Carbon::parse('2027-01-10'), Carbon::parse('2027-01-12')));
        $this->assertSame(1, $service->days(Carbon::parse('2027-01-10'), Carbon::parse('2027-01-10')));
    }

    // Preço = dias × preço diário (3 dias × 100 €)
    public function test_price_is_days_times_daily_price(): void
    {
        $machine = Machine::factory()->create(['daily_price' => 100]);

        $this->assertSame('300.00', app(RentalService::class)->priceFor($machine, Carbon::parse('2027-01-10'), Carbon::parse('2027-01-12')));
    }

    // --- Submeter o carrinho (RF10): 1 pagamento + 1 aluguer por máquina, tudo ou nada ---

    private function submit(array $items): Payment
    {
        return app(RentalService::class)->submitCart(User::factory()->create(), $items);
    }

    private function item(Machine $machine, string $start, string $end): array
    {
        return ['machine_id' => $machine->id, 'start_date' => $start, 'end_date' => $end];
    }

    // Garante que a submissão falhou com a mensagem esperada e não gravou nada
    private function assertRejected(array $items, string $message): void
    {
        try {
            $this->submit($items);
            $this->fail('Devia ter lançado BusinessRuleException.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }

        $this->assertSame(0, Payment::count());
        $this->assertSame(0, Rental::count());
    }

    public function test_submit_cart_creates_payment_and_rentals(): void
    {
        $tractor = Machine::factory()->create(['daily_price' => 100]);
        $trailer = Machine::factory()->create(['daily_price' => 50]);

        $payment = $this->submit([
            $this->item($tractor, '2027-01-10', '2027-01-12'), // 3 dias × 100 = 300
            $this->item($trailer, '2027-01-10', '2027-01-11'), // 2 dias × 50 = 100
        ])->fresh();

        $this->assertSame('400.00', $payment->total_amount);
        $this->assertSame(PaymentStatus::Pendente, $payment->status);
        $this->assertSame('01/01/2027', $payment->issue_date->format('d/m/Y'));
        $this->assertSame('Pedido de 2 máquina(s)', $payment->description);

        $this->assertSame(2, $payment->rentals()->count());
        foreach ($payment->rentals as $rental) {
            $this->assertSame(RentalStatus::Pendente, $rental->status);
            $this->assertTrue($rental->max_date_return->equalTo($rental->end_date));
        }
        $this->assertSame('300.00', $payment->rentals()->where('machine_id', $tractor->id)->first()->total_price);
    }

    public function test_submit_cart_rejects_past_start_date(): void
    {
        $this->assertRejected([$this->item(Machine::factory()->create(), '2026-12-31', '2027-01-02')], 'anterior a hoje');
    }

    public function test_submit_cart_rejects_end_before_start(): void
    {
        $this->assertRejected([$this->item(Machine::factory()->create(), '2027-01-12', '2027-01-10')], 'data de fim');
    }

    public function test_submit_cart_rejects_conflict_with_approved_rental(): void
    {
        $machine = Machine::factory()->create();
        Rental::factory()->for($machine)->status(RentalStatus::Aprovado)->between('2027-01-10', '2027-01-12')->create();
        $before = [Payment::count(), Rental::count()];

        try {
            $this->submit([$this->item($machine, '2027-01-11', '2027-01-13')]);
            $this->fail('Devia ter lançado BusinessRuleException.');
        } catch (BusinessRuleException $e) {
            $this->assertStringContainsString('já está alugada', $e->getMessage());
        }

        $this->assertSame($before, [Payment::count(), Rental::count()]);
    }

    public function test_submit_cart_rejects_same_machine_overlapping_within_cart(): void
    {
        $machine = Machine::factory()->create();

        $this->assertRejected([
            $this->item($machine, '2027-01-10', '2027-01-12'),
            $this->item($machine, '2027-01-12', '2027-01-14'),
        ], 'datas sobrepostas');
    }

    // Um item válido antes de um inválido também não pode ficar gravado (transação)
    public function test_submit_cart_is_all_or_nothing(): void
    {
        $this->assertRejected([
            $this->item(Machine::factory()->create(), '2027-01-10', '2027-01-12'),
            $this->item(Machine::factory()->status(\App\Enums\MachineStatus::Indisponivel)->create(), '2027-01-10', '2027-01-12'),
        ], 'indisponível');
    }

    public function test_submit_cart_rejects_empty_cart(): void
    {
        $this->assertRejected([], 'O carrinho está vazio.');
    }
}
