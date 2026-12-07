<?php

namespace Tests\Unit\Exceptions;

use App\Exceptions\BusinessRuleException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class BusinessRuleExceptionTest extends TestCase
{
    // Os serviços lançam esta exceção com uma mensagem em pt que vai direta para o utilizador
    public function test_keeps_user_facing_message(): void
    {
        $e = new BusinessRuleException('O carrinho está vazio.');

        $this->assertInstanceOf(RuntimeException::class, $e);
        $this->assertSame('O carrinho está vazio.', $e->getMessage());
    }
}
