<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Localização onde as máquinas estão (ex.: Ponta Delgada).
 */
class Location extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
    ];

    // Ilha de cada localização: o cliente pensa em "a minha ilha", não no nome da vila
    public const ISLANDS = [
        'Ponta Delgada' => 'São Miguel',
        'Ribeira Grande' => 'São Miguel',
        'Lagoa' => 'São Miguel',
        'Angra do Heroísmo' => 'Terceira',
        'Horta' => 'Faial',
        'Vila do Porto' => 'Santa Maria',
    ];

    public function machines(): HasMany
    {
        return $this->hasMany(Machine::class);
    }

    // Ilha da localização (null se não for conhecida). Uso: $location->island
    protected function island(): Attribute
    {
        return Attribute::get(fn () => self::ISLANDS[$this->name] ?? null);
    }

    // Nome com a ilha, ex.: "Vila do Porto (Santa Maria)". Uso: $location->label
    protected function label(): Attribute
    {
        return Attribute::get(fn () => $this->island ? "{$this->name} ({$this->island})" : $this->name);
    }
}
