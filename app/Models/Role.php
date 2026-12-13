<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Papel de um utilizador: administrador ou cliente.
 */
class Role extends Model
{
    // Nomes dos papéis (iguais aos valores guardados na coluna name)
    public const ADMIN = 'admin';
    public const CLIENTE = 'cliente';

    protected $fillable = [
        'name',
        'description',
    ];

    // Nome para mostrar nas páginas
    public function label(): string
    {
        return $this->name === self::ADMIN ? 'Administrador' : 'Cliente';
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
