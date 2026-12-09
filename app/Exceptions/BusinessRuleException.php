<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Lançada pelos serviços quando uma regra de negócio é violada
 * (ex.: datas em conflito, aprovar um aluguer que já não está pendente).
 * A mensagem é em português e é mostrada diretamente ao utilizador:
 * na web como flash de erro, na API como resposta 422.
 */
class BusinessRuleException extends RuntimeException
{
}
