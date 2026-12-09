<?php

namespace App\Enums;

/**
 * Estado de uma máquina, mudado à mão pelo admin (RF18).
 * É independente dos registos de manutenção: estes bloqueiam só as datas em que decorrem.
 */
enum MachineStatus: string
{
    case Disponivel = 'disponivel';
    case Manutencao = 'manutencao';
    case Indisponivel = 'indisponivel';

    // Texto mostrado na interface
    public function label(): string
    {
        return match ($this) {
            self::Disponivel => 'Disponível',
            self::Manutencao => 'Em manutenção',
            self::Indisponivel => 'Indisponível',
        };
    }

    // Cor do Bootstrap para o badge (ex.: <span class="badge text-bg-{{ $machine->status->badge() }}">)
    public function badge(): string
    {
        return match ($this) {
            self::Disponivel => 'success',
            self::Manutencao => 'warning',
            self::Indisponivel => 'danger',
        };
    }
}
