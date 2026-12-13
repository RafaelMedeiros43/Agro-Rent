<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Regras de negócio dos utilizadores (usado pela API e pelo CRUD admin da web).
 */
class UserService
{
    // Remove um utilizador e os seus tokens da API
    public function delete(User $actor, User $user): void
    {
        if ($actor->is($user)) {
            throw new BusinessRuleException('Não pode remover a sua própria conta.');
        }

        // shortcut: ainda não recusa quem tem alugueres; juntar a verificação quando o C trouxer User::rentals()

        DB::transaction(function () use ($user) {
            $user->tokens()->delete();
            $user->delete();
        });
    }
}
