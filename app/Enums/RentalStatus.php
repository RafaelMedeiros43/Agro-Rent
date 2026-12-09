<?php

namespace App\Enums;

/**
 * Estados de um aluguer.
 * Caminho normal: pendente → aprovado → ativo → devolvido.
 * Saídas: rejeitado (pelo admin) ou cancelado (pelo cliente), só a partir de pendente.
 */
enum RentalStatus: string
{
    case Pendente = 'pendente';
    case Aprovado = 'aprovado';
    case Rejeitado = 'rejeitado';
    case Cancelado = 'cancelado';
    case Ativo = 'ativo';
    case Devolvido = 'devolvido';

    // Texto mostrado na interface
    public function label(): string
    {
        return match ($this) {
            self::Pendente => 'Pendente',
            self::Aprovado => 'Aprovado',
            self::Rejeitado => 'Rejeitado',
            self::Cancelado => 'Cancelado',
            self::Ativo => 'Ativo',
            self::Devolvido => 'Devolvido',
        };
    }

    // Cor do Bootstrap para o badge (ex.: <span class="badge text-bg-{{ $status->badge() }}">)
    public function badge(): string
    {
        return match ($this) {
            self::Pendente => 'warning',
            self::Aprovado => 'primary',
            self::Rejeitado => 'danger',
            self::Cancelado => 'secondary',
            self::Ativo => 'info',
            self::Devolvido => 'success',
        };
    }
}
