<?php

namespace Tests\Unit\Enums;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use PHPUnit\Framework\TestCase;

class StatusEnumsTest extends TestCase
{
    // Os valores guardados na base de dados têm de ser exatamente estes (secção 3 da ESTRUTURA_E_DIVISAO)
    public function test_rental_status_values(): void
    {
        $this->assertSame(
            ['pendente', 'aprovado', 'rejeitado', 'cancelado', 'ativo', 'devolvido'],
            array_column(RentalStatus::cases(), 'value')
        );
    }

    public function test_payment_status_values(): void
    {
        $this->assertSame(
            ['pendente', 'pago', 'falhado', 'cancelado'],
            array_column(PaymentStatus::cases(), 'value')
        );
    }

    public function test_rental_status_labels_in_portuguese(): void
    {
        $this->assertSame('Pendente', RentalStatus::Pendente->label());
        $this->assertSame('Aprovado', RentalStatus::Aprovado->label());
        $this->assertSame('Rejeitado', RentalStatus::Rejeitado->label());
        $this->assertSame('Cancelado', RentalStatus::Cancelado->label());
        $this->assertSame('Ativo', RentalStatus::Ativo->label());
        $this->assertSame('Devolvido', RentalStatus::Devolvido->label());
    }

    public function test_payment_status_labels_in_portuguese(): void
    {
        $this->assertSame('Pendente', PaymentStatus::Pendente->label());
        $this->assertSame('Pago', PaymentStatus::Pago->label());
        $this->assertSame('Falhado', PaymentStatus::Falhado->label());
        $this->assertSame('Cancelado', PaymentStatus::Cancelado->label());
    }

    public function test_badges_are_bootstrap_colours(): void
    {
        $this->assertSame('warning', RentalStatus::Pendente->badge());
        $this->assertSame('primary', RentalStatus::Aprovado->badge());
        $this->assertSame('info', RentalStatus::Ativo->badge());
        $this->assertSame('success', RentalStatus::Devolvido->badge());
        $this->assertSame('danger', RentalStatus::Rejeitado->badge());
        $this->assertSame('secondary', RentalStatus::Cancelado->badge());

        $this->assertSame('warning', PaymentStatus::Pendente->badge());
        $this->assertSame('success', PaymentStatus::Pago->badge());
        $this->assertSame('danger', PaymentStatus::Falhado->badge());
        $this->assertSame('secondary', PaymentStatus::Cancelado->badge());
    }
}
