<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registo de uma manutenção de uma máquina (RF19).
 * Durante [start_date, end_date] a máquina não pode ser alugada.
 * A criação com verificação de conflitos fica no MaintenanceService (tarefa B4).
 */
class MaintenanceLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'machine_id',
        'start_date',
        'end_date',
        'reason',
        'cost',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'cost' => 'decimal:2',
        ];
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }
}
