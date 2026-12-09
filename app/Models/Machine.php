<?php

namespace App\Models;

use App\Enums\MachineStatus;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Máquina concreta que se aluga (tem matrícula, preço diário e fotografias).
 * As relações com os alugueres (rentals, scopeAvailableBetween) são acrescentadas pelo Elemento C.
 */
class Machine extends Model
{
    use HasFactory;

    protected $fillable = [
        'equipment_model_id',
        'location_id',
        'license_plate',
        'status',
        'image_paths',
        'daily_price',
    ];

    // Uma máquina nova começa disponível e sem fotografias
    protected $attributes = [
        'status' => 'disponivel',
        'image_paths' => '[]',
    ];

    protected function casts(): array
    {
        return [
            'status' => MachineStatus::class,
            'image_paths' => 'array',
            'daily_price' => 'decimal:2',
        ];
    }

    public function equipmentModel(): BelongsTo
    {
        return $this->belongsTo(EquipmentModel::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function maintenanceLogs(): HasMany
    {
        return $this->hasMany(MaintenanceLog::class);
    }

    // Nome para mostrar: "{marca} {modelo}", ex.: "John Deere 6120M". Uso: $machine->display_name
    protected function displayName(): Attribute
    {
        return Attribute::get(fn () => trim(
            ($this->equipmentModel?->brand ?? '').' '.($this->equipmentModel?->model_name ?? '')
        ));
    }

    // URL da fotografia de capa: a primeira foto, ou a imagem de exemplo da categoria. Uso: $machine->cover_image_url
    protected function coverImageUrl(): Attribute
    {
        return Attribute::get(function () {
            $first = $this->image_paths[0] ?? null;

            if ($first) {
                return Storage::disk('public')->url($first);
            }

            // Ex.: categoria "Tratores" → public/images/placeholders/tratores.svg
            $slug = Str::slug($this->equipmentModel?->category?->type ?? '');
            $placeholder = "images/placeholders/{$slug}.svg";

            if ($slug === '' || ! file_exists(public_path($placeholder))) {
                $placeholder = 'images/placeholders/maquina.svg';
            }

            return asset($placeholder);
        });
    }
}
