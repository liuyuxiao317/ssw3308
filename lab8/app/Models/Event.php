<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    use HasFactory;

    public const CATEGORIES = ['Sports', 'Technology', 'Academic', 'Culture'];

    protected $fillable = [
        'user_id',
        'title',
        'description',
        'category',
        'starts_at',
        'venue',
        'capacity',
        'status',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

   
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'capacity' => 'integer',
        ];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('starts_at', '>=', now());
    }

    /**
     * Shared by the Blade list and the JSON API so both apply identical filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('venue', 'like', "%{$search}%");
                });
            })
            ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->where('category', $category))
            ->when($filters['availability'] ?? null, function (Builder $query, string $availability): void {
                $operator = $availability === 'full' ? '>=' : '<';
                $query->whereRaw(
                    "(select count(*) from registrations where registrations.event_id = events.id) {$operator} events.capacity"
                );
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when(! empty($filters['upcoming']), fn (Builder $query) => $query->upcoming());
    }

    public function confirmedCount(): int
    {
        return $this->registrations()->count();
    }

    public function remainingSeats(): int
    {
        return max(0, $this->capacity - $this->confirmedCount());
    }

    public function isFull(): bool
    {
        return $this->remainingSeats() === 0;
    }
}
