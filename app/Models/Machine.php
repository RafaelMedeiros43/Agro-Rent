<?php

namespace App\Models;

use App\Enums\MachineStatus;
use App\Services\AvailabilityService;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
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

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function scopeAvailableBetween(Builder $query, CarbonInterface $start, CarbonInterface $end): Builder
    {
        return app(AvailabilityService::class)->availableBetween($query, $start, $end);
    }

    /**
     * Filtros do catálogo (RF09), usados pelo catálogo web e pela API. Uso: Machine::filter($filtros)
     * $filters vem validado pelo CatalogFilterRequest; os filtros vazios são ignorados.
     * Com as duas datas, só ficam as máquinas livres nesse período (scopeAvailableBetween, do Elemento C).
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            // "maquinas" ou "acessorios": pela marca is_accessory da categoria
            ->when($filters['group'] ?? null, fn (Builder $q, $group) => $q->whereHas(
                'equipmentModel.category',
                fn (Builder $c) => $c->where('is_accessory', $group === 'acessorios')
            ))
            ->when($filters['category_id'] ?? null, fn (Builder $q, $id) => $q->whereHas('equipmentModel', fn (Builder $m) => $m->where('category_id', $id)))
            ->when($filters['brand'] ?? null, fn (Builder $q, $brand) => $q->whereHas('equipmentModel', fn (Builder $m) => $m->where('brand', $brand)))
            ->when($filters['equipment_model_id'] ?? null, fn (Builder $q, $id) => $q->where('equipment_model_id', $id))
            // Ilha: todas as localizações dessa ilha (Location::ISLANDS)
            ->when($filters['island'] ?? null, fn (Builder $q, $island) => $q->whereHas(
                'location',
                fn (Builder $l) => $l->whereIn('name', array_keys(Location::ISLANDS, $island, true))
            ))
            ->when($filters['location_id'] ?? null, fn (Builder $q, $id) => $q->where('location_id', $id))
            ->when($filters['min_price'] ?? null, fn (Builder $q, $min) => $q->where('daily_price', '>=', $min))
            ->when($filters['max_price'] ?? null, fn (Builder $q, $max) => $q->where('daily_price', '<=', $max))
            ->when(isset($filters['start_date'], $filters['end_date']), fn (Builder $q) => $q->availableBetween(
                Carbon::parse($filters['start_date']),
                Carbon::parse($filters['end_date'])
            ));
    }

    // Nome para mostrar: "{marca} {modelo}", ex.: "John Deere 6120M". Uso: $machine->display_name
    protected function displayName(): Attribute
    {
        return Attribute::get(fn () => trim(
            ($this->equipmentModel?->brand ?? '').' '.($this->equipmentModel?->model_name ?? '')
        ));
    }

    // Imagem de exemplo da categoria (ex.: "Tratores" → images/placeholders/tratores.jpg).
    // Primeiro a fotografia (.jpg), depois a ilustração (.svg) e, sem nenhuma, a genérica.
    public static function placeholderPath(?string $category): string
    {
        $slug = Str::slug($category ?? '');

        foreach (['jpg', 'svg'] as $extension) {
            if ($slug !== '' && file_exists(public_path("images/placeholders/{$slug}.{$extension}"))) {
                return "images/placeholders/{$slug}.{$extension}";
            }
        }

        return 'images/placeholders/maquina.svg';
    }

    // URL da fotografia de capa: a primeira foto, ou a imagem de exemplo da categoria. Uso: $machine->cover_image_url
    protected function coverImageUrl(): Attribute
    {
        return Attribute::get(function () {
            $first = $this->image_paths[0] ?? null;

            if ($first) {
                return Storage::disk('public')->url($first);
            }

            return asset(self::placeholderPath($this->equipmentModel?->category?->type));
        });
    }
}
