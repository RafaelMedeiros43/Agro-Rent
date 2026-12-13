<?php

namespace App\Models;

use App\Enums\RentalStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rental extends Model
{
    use HasFactory;

    protected $fillable = [
        'machine_id',
        'user_id',
        'payment_id',
        'start_date',
        'end_date',
        'max_date_return',
        'actual_date_return',
        'total_price',
        'penalty_price',
        'status',
    ];

    protected $attributes = [
        'penalty_price' => 0,
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'max_date_return' => 'date',
            'actual_date_return' => 'date',
            'total_price' => 'decimal:2',
            'penalty_price' => 'decimal:2',
            'status' => RentalStatus::class,
        ];
    }

    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function isOwnedBy(User $user): bool
    {
        return (int) $this->user_id === (int) $user->getKey();
    }

    public function scopeBlocking(Builder $query): Builder
    {
        return $query->whereIn('status', [RentalStatus::Aprovado, RentalStatus::Ativo]);
    }
}
