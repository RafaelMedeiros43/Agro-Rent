<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Lançada pelos serviços quando uma regra de negócio é violada
 * (ex.: datas em conflito, aprovar um aluguer que já não está pendente).
 * A mensagem é em português e é mostrada diretamente ao utilizador:
 * na web como flash de erro, na API como resposta 422.
 */
class BusinessRuleException extends RuntimeException implements ShouldntReport
{
    // O Laravel chama este método quando a exceção não é apanhada: os controllers não precisam de try/catch
    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], 422);
        }

        return back()->withInput()->with('error', $this->getMessage());
    }
}
