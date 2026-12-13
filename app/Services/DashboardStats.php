<?php

namespace App\Services;

use App\Enums\MachineStatus;
use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Models\Machine;
use App\Models\Payment;
use App\Models\Rental;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Números do dashboard (RF20). Cada método é uma pergunta à base de dados, para ser fácil de testar e explicar.
 */
class DashboardStats
{
    // Alugueres que contam como "alugados" (pedidos rejeitados, cancelados ou pendentes não contam)
    private const RENTED = [RentalStatus::Aprovado, RentalStatus::Ativo, RentalStatus::Devolvido];

    // Número de máquinas em cada estado, sempre com os três estados (0 se não houver)
    public function machinesByStatus(): array
    {
        // Uma só query: SELECT status, COUNT(*) ... GROUP BY status
        $counts = Machine::query()->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $result = [];
        foreach (MachineStatus::cases() as $status) {
            $result[$status->value] = (int) ($counts[$status->value] ?? 0);
        }

        return $result;
    }

    public function activeRentalsCount(): int
    {
        return Rental::where('status', RentalStatus::Ativo)->count();
    }

    public function pendingRentalsCount(): int
    {
        return Rental::where('status', RentalStatus::Pendente)->count();
    }

    // Ativos cuja data máxima de devolução já passou (os mais atrasados primeiro)
    public function overdueRentals(): Collection
    {
        return Rental::with(['user', 'machine.equipmentModel'])
            ->where('status', RentalStatus::Ativo)
            ->whereDate('max_date_return', '<', today())
            ->orderBy('max_date_return')
            ->get();
    }

    // As máquinas com mais alugueres (aprovados, ativos ou devolvidos)
    public function topMachines(int $limit = 5): Collection
    {
        return Machine::with('equipmentModel')
            ->withCount(['rentals' => fn ($q) => $q->whereIn('status', self::RENTED)])
            ->whereHas('rentals', fn ($q) => $q->whereIn('status', self::RENTED))
            ->orderByDesc('rentals_count')
            ->limit($limit)
            ->get();
    }

    // Soma dos pagamentos pagos, como string com 2 casas decimais (ex.: "1234.50")
    public function revenue(): string
    {
        $total = Payment::where('status', PaymentStatus::Pago)->sum('total_amount');

        return number_format((float) $total, 2, '.', '');
    }

    // Receita paga por mês nos últimos 12 meses: ['2026-02' => '0.00', ..., '2027-01' => '150.00']
    public function revenueByMonth(): array
    {
        $first = today()->startOfMonth()->subMonths(11);

        // Começa todos os meses a 0, para o gráfico não ter buracos
        $months = [];
        for ($i = 0; $i < 12; $i++) {
            $months[$first->copy()->addMonths($i)->format('Y-m')] = 0.0;
        }

        // Agrupa em PHP (e não em SQL) porque a função de datas é diferente no MySQL e no SQLite dos testes
        $payments = Payment::where('status', PaymentStatus::Pago)
            ->whereDate('issue_date', '>=', $first)
            ->get(['issue_date', 'total_amount']);

        foreach ($payments as $payment) {
            $months[$payment->issue_date->format('Y-m')] += (float) $payment->total_amount;
        }

        return array_map(fn ($value) => number_format($value, 2, '.', ''), $months);
    }

    // Alugueres de um cliente separados em: em curso, pendentes e passados (uma só query)
    public function forClient(User $user): array
    {
        $rentals = $user->rentals()
            ->with('machine.equipmentModel')
            ->latest('start_date')
            ->get();

        return [
            'active' => $rentals->filter(fn ($r) => in_array($r->status, [RentalStatus::Aprovado, RentalStatus::Ativo], true))->values(),
            'pending' => $rentals->where('status', RentalStatus::Pendente)->values(),
            'past' => $rentals->filter(fn ($r) => in_array($r->status, [RentalStatus::Devolvido, RentalStatus::Rejeitado, RentalStatus::Cancelado], true))->values(),
        ];
    }
}
