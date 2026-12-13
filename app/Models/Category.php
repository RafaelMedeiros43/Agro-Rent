<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * Categoria (ex.: Tratores). Uma categoria tem vários modelos.
 * is_accessory separa as "Máquinas" (tratores, ceifeiras…) dos "Acessórios" (reboques, pulverizadores…).
 */
class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'description',
        'is_accessory',
    ];

    protected function casts(): array
    {
        return [
            'is_accessory' => 'boolean',
        ];
    }

    public function equipmentModels(): HasMany
    {
        return $this->hasMany(EquipmentModel::class);
    }

    // Máquinas da categoria, através dos modelos (categories → equipment_models → machines)
    public function machines(): HasManyThrough
    {
        return $this->hasManyThrough(Machine::class, EquipmentModel::class);
    }

    // Só as categorias de máquinas. Uso: Category::machinery()->get()
    public function scopeMachinery(Builder $query): Builder
    {
        return $query->where('is_accessory', false);
    }

    // Só as categorias de acessórios. Uso: Category::accessories()->get()
    public function scopeAccessories(Builder $query): Builder
    {
        return $query->where('is_accessory', true);
    }
}
