<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Machine;
use App\Models\MaintenanceLog;
use Illuminate\Support\Facades\DB;

/**
 * Registo de manutenções (RF19). Regra: não se marca uma manutenção por cima de um aluguer
 * aprovado ou ativo dessa máquina. (Os alugueres pendentes não contam: ao aprová-los, o
 * AvailabilityService do Elemento C vê a manutenção e recusa a aprovação.)
 */
class MaintenanceService
{
    /**
     * Cria a manutenção. $data: start_date, end_date, reason, cost.
     * Lança BusinessRuleException se houver um aluguer aprovado/ativo nesse período.
     */
    public function create(Machine $machine, array $data): MaintenanceLog
    {
        return DB::transaction(function () use ($machine, $data) {
            $this->lockAndCheck($machine, $data['start_date'], $data['end_date']);

            return $machine->maintenanceLogs()->create($data);
        });
    }

    /**
     * Altera uma manutenção, com a mesma verificação.
     */
    public function update(MaintenanceLog $log, array $data): void
    {
        DB::transaction(function () use ($log, $data) {
            $this->lockAndCheck($log->machine, $data['start_date'], $data['end_date']);

            $log->update($data);
        });
    }

    /**
     * Bloqueia a linha da máquina até ao fim da transação (lockForUpdate), para que ninguém aprove
     * um aluguer dela ao mesmo tempo, e depois verifica se há alugueres aprovados/ativos sobrepostos.
     * Dois intervalos sobrepõem-se quando início1 ≤ fim2 e fim1 ≥ início2.
     */
    private function lockAndCheck(Machine $machine, string $start, string $end): void
    {
        Machine::whereKey($machine->id)->lockForUpdate()->first();

        $conflict = $machine->rentals()
            ->blocking()
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->exists();

        if ($conflict) {
            throw new BusinessRuleException('Existe um aluguer aprovado/ativo nesse período.');
        }
    }
}
