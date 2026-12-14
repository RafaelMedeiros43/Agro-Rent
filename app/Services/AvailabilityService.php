<?php

namespace App\Services;

use App\Enums\MachineStatus;
use App\Models\Machine;
use App\Support\Format;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Regra de conflito de datas (RF11), num só sítio, usada para:
 * - submeter o carrinho e aprovar alugueres (conflictFor);
 * - o filtro por datas do catálogo e da API (availableBetween, usado pelo Machine::scopeAvailableBetween).
 *
 * Dois intervalos [s1, e1] e [s2, e2] sobrepõem-se quando s1 ≤ e2 e e1 ≥ s2.
 * Só bloqueiam os alugueres aprovados ou ativos (vários pendentes podem sobrepor-se).
 */
class AvailabilityService
{
    /**
     * Devolve a mensagem do conflito (em pt) ou null se a máquina estiver livre nessas datas.
     * $ignoreRentalId serve para, ao aprovar um aluguer, não o comparar consigo próprio.
     */
    public function conflictFor(Machine $machine, CarbonInterface $start, CarbonInterface $end, ?int $ignoreRentalId = null): ?string
    {
        if ($machine->status === MachineStatus::Indisponivel) {
            return 'A máquina está indisponível.';
        }

        $rental = $machine->rentals()
            ->blocking()
            ->when($ignoreRentalId, fn (Builder $q, int $id) => $q->whereKeyNot($id))
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->orderBy('start_date')
            ->first();

        if ($rental) {
            return 'A máquina já está alugada '.$this->period($rental->start_date, $rental->end_date).'.';
        }

        $maintenance = $machine->maintenanceLogs()
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->orderBy('start_date')
            ->first();

        if ($maintenance) {
            return 'A máquina está em manutenção '.$this->period($maintenance->start_date, $maintenance->end_date).'.';
        }

        return null;
    }

    /**
     * Texto do período para as mensagens: "no dia 17/12/2026" (um só dia) ou "entre 10/01/2027 e 12/01/2027".
     */
    private function period(CarbonInterface $start, CarbonInterface $end): string
    {
        if ($start->isSameDay($end)) {
            return 'no dia '.Format::date($start);
        }

        return 'entre '.Format::date($start).' e '.Format::date($end);
    }

    /**
     * A mesma regra em SQL: restringe uma query de máquinas às que estão livres entre $start e $end.
     */
    public function availableBetween(Builder $machines, CarbonInterface $start, CarbonInterface $end): Builder
    {
        return $machines
            ->where('status', '!=', MachineStatus::Indisponivel)
            ->whereDoesntHave('rentals', fn (Builder $q) => $q->blocking()
                ->whereDate('start_date', '<=', $end)
                ->whereDate('end_date', '>=', $start))
            ->whereDoesntHave('maintenanceLogs', fn (Builder $q) => $q
                ->whereDate('start_date', '<=', $end)
                ->whereDate('end_date', '>=', $start));
    }
}
