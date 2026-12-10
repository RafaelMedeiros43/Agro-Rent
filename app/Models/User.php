<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Utilizador da plataforma (admin ou cliente). O login é feito no Auth0,
 * por isso não há palavra-passe; a conta liga-se pelo auth0_id.
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'auth0_id',
        'name',
        'email',
        'address',
        'phone',
        'nif',
    ];

    protected $hidden = [
        'remember_token',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    // É administrador?
    public function isAdmin(): bool
    {
        return $this->role?->name === Role::ADMIN;
    }

    // O perfil está completo quando tem morada, telefone e NIF (pedidos no primeiro login)
    public function hasCompletedProfile(): bool
    {
        return filled($this->address) && filled($this->phone) && filled($this->nif);
    }
}
