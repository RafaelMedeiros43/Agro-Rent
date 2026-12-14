<?php

namespace Database\Seeders;

use App\Enums\MachineStatus;
use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Models\Machine;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use App\Services\PaymentService;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Alugueres e pagamentos de demonstração (RNF05, RNF07).
 * Corre depois dos seeders do A (utilizadores) e do B (máquinas).
 *
 * Como funciona:
 * 1. Para cada máquina percorre-se uma linha do tempo (dos últimos ~90 dias aos próximos 60) e criam-se
 *    alugueres seguidos, sempre com intervalo entre eles → nunca há sobreposições.
 * 2. O estado de cada aluguer depende das datas: passado → devolvido/rejeitado/cancelado;
 *    inclui hoje → ativo; futuro → pendente/aprovado/rejeitado/cancelado.
 *    As primeiras máquinas recebem casos garantidos (atrasos, penalizações, cada estado).
 * 3. Os alugueres são agrupados em pagamentos de 1 a 3, com estados coerentes com as regras
 *    ("primeiro paga, depois leva a máquina").
 */
class RentalSeeder extends Seeder
{
    private Carbon $today;

    public function run(PaymentService $payments): void
    {
        $this->today = today();

        // As máquinas "Em manutenção" têm uma manutenção a decorrer (MachineSeeder): não recebem alugueres
        $machines = Machine::where('status', '!=', MachineStatus::Manutencao)->get();
        $demo = User::where('email', env('DEMO_CLIENT_EMAIL'))->first();
        // Clientes = todos menos o admin (quando o A tiver os papéis, pode filtrar-se pelo papel "cliente")
        $clients = User::query()
            ->when(env('ADMIN_EMAIL'), fn ($q, $adminEmail) => $q->where('email', '!=', $adminEmail))
            ->get();

        if ($machines->isEmpty() || $clients->isEmpty()) {
            return; // ainda não há máquinas ou clientes
        }

        // 1 e 2: rascunhos de alugueres (ainda sem cliente nem pagamento)
        $drafts = collect();
        foreach ($machines->values() as $index => $machine) {
            $drafts = $drafts->merge($this->timelineFor($machine, $index));
        }

        // 3: agrupar por tipo e criar os pagamentos
        $this->createPayments($drafts, $clients, $demo, $payments);
    }

    /**
     * Alugueres de uma máquina, em sequência e sem sobreposições.
     */
    private function timelineFor(Machine $machine, int $index): Collection
    {
        $drafts = collect();
        $cursor = $this->today->copy()->subDays(rand(60, 90));

        // Casos garantidos nas primeiras máquinas, para haver sempre dados de todos os tipos
        $forced = $this->forcedCase($machine, $index);
        if ($forced) {
            $drafts->push($forced);
            $cursor = $forced['status'] === RentalStatus::Ativo
                ? $this->today->copy()->addDays(rand(5, 10))   // a máquina está fora: só volta depois de hoje
                : $forced['end_date']->copy()->addDays(rand(2, 6));
        }

        // Alugueres aleatórios até daqui a 60 dias
        while ($cursor->lt($this->today->copy()->addDays(60))) {
            $start = $cursor->copy();
            $end = $start->copy()->addDays(rand(0, 6)); // 1 a 7 dias

            $draft = $this->randomCase($machine, $start, $end);
            $drafts->push($draft);

            // Um aluguer atrasado mantém a máquina fora até depois de hoje
            $cursor = ($draft['status'] === RentalStatus::Ativo && $end->lt($this->today))
                ? $this->today->copy()->addDays(rand(3, 8))
                : $end->copy()->addDays(rand(2, 10));
        }

        return $drafts;
    }

    private function forcedCase(Machine $machine, int $index): ?array
    {
        $t = $this->today;

        return match ($index) {
            0, 1, 2 => $this->draft($machine, $t->copy()->subDays(8), $t->copy()->subDays(3), RentalStatus::Ativo), // atrasado
            3, 4 => $this->draft($machine, $t->copy()->subDays(20), $t->copy()->subDays(16), RentalStatus::Devolvido, $t->copy()->subDays(14)), // 2 dias de atraso
            5 => $this->draft($machine, $t->copy()->subDays(30), $t->copy()->subDays(27), RentalStatus::Devolvido, $t->copy()->subDays(27)), // a horas
            6 => $this->draft($machine, $t->copy()->subDay(), $t->copy()->addDays(3), RentalStatus::Ativo),
            7 => $this->draft($machine, $t->copy()->addDays(5), $t->copy()->addDays(7), RentalStatus::Pendente),
            8 => $this->draft($machine, $t->copy()->addDays(10), $t->copy()->addDays(12), RentalStatus::Aprovado),
            9 => $this->draft($machine, $t->copy()->addDays(4), $t->copy()->addDays(6), RentalStatus::Rejeitado),
            10 => $this->draft($machine, $t->copy()->addDays(8), $t->copy()->addDays(9), RentalStatus::Cancelado),
            default => null,
        };
    }

    private function randomCase(Machine $machine, Carbon $start, Carbon $end): array
    {
        // Já terminou
        if ($end->lt($this->today)) {
            $roll = rand(1, 100);
            if ($roll <= 15) {
                return $this->draft($machine, $start, $end, RentalStatus::Rejeitado);
            }
            if ($roll <= 25) {
                return $this->draft($machine, $start, $end, RentalStatus::Cancelado);
            }
            // Devolvido: 20% com 1 a 3 dias de atraso (sem passar de hoje)
            $returned = rand(1, 100) <= 20 ? $end->copy()->addDays(rand(1, 3))->min($this->today) : $end->copy();

            return $this->draft($machine, $start, $end, RentalStatus::Devolvido, $returned);
        }

        // Está a decorrer hoje
        if ($start->lte($this->today)) {
            return $this->draft($machine, $start, $end, RentalStatus::Ativo);
        }

        // Ainda não começou
        $status = collect([
            RentalStatus::Pendente, RentalStatus::Pendente, RentalStatus::Aprovado, RentalStatus::Aprovado,
            RentalStatus::Rejeitado, RentalStatus::Cancelado,
        ])->random();

        return $this->draft($machine, $start, $end, $status);
    }

    /**
     * Um aluguer por gravar, com o preço e a penalização já calculados.
     */
    private function draft(Machine $machine, Carbon $start, Carbon $end, RentalStatus $status, ?Carbon $returned = null): array
    {
        $days = $start->diffInDays($end) + 1;
        $lateDays = $returned ? max(0, $end->diffInDays($returned, false)) : 0;

        return [
            'machine' => $machine,
            'start_date' => $start,
            'end_date' => $end,
            'status' => $status,
            'actual_date_return' => $returned,
            'total_price' => round($days * $machine->daily_price, 2),
            'penalty_price' => round($machine->daily_price * $lateDays * 1.5, 2), // preço diário × dias de atraso × 1,5
        ];
    }

    /**
     * Agrupa os alugueres em pagamentos de 1 a 3, por tipo, para os estados ficarem coerentes.
     */
    private function createPayments(Collection $drafts, Collection $clients, ?User $demo, PaymentService $payments): void
    {
        $groups = [
            'pendente' => [RentalStatus::Pendente],
            'aprovado' => [RentalStatus::Aprovado],
            'ativo' => [RentalStatus::Ativo],
            'devolvido' => [RentalStatus::Devolvido],
            'anulado' => [RentalStatus::Rejeitado, RentalStatus::Cancelado],
        ];
        // Pagamentos dos aprovados vão rodando entre estes estados (ainda não foram levantados)
        $approvedPaymentStatus = [PaymentStatus::Falhado, PaymentStatus::Pago, PaymentStatus::Pendente];

        foreach ($groups as $group => $statuses) {
            $chunks = $drafts->filter(fn ($d) => in_array($d['status'], $statuses))->shuffle()->values();
            $chunkIndex = 0;

            while ($chunks->isNotEmpty()) {
                $chunk = $chunks->splice(0, rand(1, 3));

                // O cliente demo fica com o primeiro grupo de cada tipo principal
                $client = ($chunkIndex === 0 && $demo && $group !== 'anulado') ? $demo : $clients->random();

                $paymentStatus = match ($group) {
                    'pendente' => PaymentStatus::Pendente,
                    'aprovado' => $approvedPaymentStatus[$chunkIndex % 3],
                    'ativo', 'devolvido' => PaymentStatus::Pago,
                    'anulado' => PaymentStatus::Cancelado,
                };

                $this->createPayment($chunk, $client, $paymentStatus, $payments);
                $chunkIndex++;
            }
        }
    }

    private function createPayment(Collection $chunk, User $client, PaymentStatus $status, PaymentService $payments): void
    {
        $issueDate = $chunk->min('start_date')->copy()->subDays(rand(1, 5))->min($this->today);

        $payment = Payment::create([
            'issue_date' => $issueDate,
            'total_amount' => 0,
            'status' => $status,
            'description' => 'Pedido de '.$chunk->count().' máquina(s)',
        ]);

        foreach ($chunk as $d) {
            $rental = new Rental([
                'machine_id' => $d['machine']->id,
                'user_id' => $client->id,
                'start_date' => $d['start_date'],
                'end_date' => $d['end_date'],
                'max_date_return' => $d['end_date'],
                'actual_date_return' => $d['actual_date_return'],
                'total_price' => $d['total_price'],
                'penalty_price' => $d['penalty_price'],
                'status' => $d['status'],
            ]);
            $rental->payment()->associate($payment);
            $rental->created_at = $issueDate; // data do pedido
            $rental->save();

            // Penalização num pagamento já pago → volta a pendente, com a explicação na descrição
            if ($d['penalty_price'] > 0) {
                if ($payment->status === PaymentStatus::Pago) {
                    $payment->status = PaymentStatus::Pendente;
                }
                $payment->description .= ' | Penalização de '.Format::money($d['penalty_price'])
                    .' por atraso na máquina '.$d['machine']->license_plate.'.';
            }
        }

        $payments->recalculate($payment);
    }
}
