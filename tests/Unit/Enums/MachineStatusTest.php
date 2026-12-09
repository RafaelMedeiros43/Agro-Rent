<?php

namespace Tests\Unit\Enums;

use App\Enums\MachineStatus;
use PHPUnit\Framework\TestCase;

/**
 * Estados de uma máquina (Elemento B): valores guardados na BD, texto e cor na interface.
 */
class MachineStatusTest extends TestCase
{
    public function test_valores_guardados_na_base_de_dados(): void
    {
        $this->assertSame('disponivel', MachineStatus::Disponivel->value);
        $this->assertSame('manutencao', MachineStatus::Manutencao->value);
        $this->assertSame('indisponivel', MachineStatus::Indisponivel->value);
        $this->assertCount(3, MachineStatus::cases());
    }

    public function test_labels_em_portugues(): void
    {
        $this->assertSame('Disponível', MachineStatus::Disponivel->label());
        $this->assertSame('Em manutenção', MachineStatus::Manutencao->label());
        $this->assertSame('Indisponível', MachineStatus::Indisponivel->label());
    }

    public function test_cada_estado_tem_cor_do_bootstrap(): void
    {
        $this->assertSame('success', MachineStatus::Disponivel->badge());
        $this->assertSame('warning', MachineStatus::Manutencao->badge());
        $this->assertSame('danger', MachineStatus::Indisponivel->badge());
    }
}
