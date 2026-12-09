<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Modelo de equipamento (marca + nome do modelo, ex.: John Deere 6120M).
 * Pertence a uma categoria e tem várias máquinas concretas.
 */
class EquipmentModel extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'brand',
        'model_name',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function machines(): HasMany
    {
        return $this->hasMany(Machine::class);
    }
}
