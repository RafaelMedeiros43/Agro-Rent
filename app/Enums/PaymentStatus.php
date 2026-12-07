<?php

namespace App\Enums;

/**
 * Estados de um pagamento (não há pagamentos reais: o admin muda o estado à mão).
 * "cancelado" só é posto automaticamente, quando todos os alugueres do pagamento
 * foram rejeitados ou cancelados.
 */
enum PaymentStatus: string
{
    case Pendente = 'pendente';
    case Pago = 'pago';
    case Falhado = 'falhado';
    case Cancelado = 'cancelado';

    // Texto mostrado na interface
    public function label(): string
    {
        return match ($this) {
            self::Pendente => 'Pendente',
            self::Pago => 'Pago',
            self::Falhado => 'Falhado',
            self::Cancelado => 'Cancelado',
        };
    }

    // Cor do Bootstrap para o badge
    public function badge(): string
    {
        return match ($this) {
            self::Pendente => 'warning',
            self::Pago => 'success',
            self::Falhado => 'danger',
            self::Cancelado => 'secondary',
        };
    }
}
