<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Categoria de máquinas (ex.: Tratores). Uma categoria tem vários modelos.
 */
class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'description',
    ];

    public function equipmentModels(): HasMany
    {
        return $this->hasMany(EquipmentModel::class);
    }
}
