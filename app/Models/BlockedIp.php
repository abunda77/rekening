<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockedIp extends Model
{
    use HasUuids;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'ip_address',
        'reason',
        'blocked_by',
        'blocked_by_name',
        'blocked_until',
        'is_active',
        'hits',
        'last_hit_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'hits' => 'integer',
            'blocked_until' => 'datetime',
            'last_hit_at' => 'datetime',
        ];
    }

    /**
     * The administrator that added the entry.
     *
     * @return BelongsTo<User, $this>
     */
    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    /**
     * Narrow the query to entries that currently reject requests.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(function (Builder $query) {
                $query->whereNull('blocked_until')
                    ->orWhere('blocked_until', '>', now());
            });
    }

    /**
     * Narrow the query to a search term across the visible columns.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term) {
            $query->where('ip_address', 'like', "%{$term}%")
                ->orWhere('reason', 'like', "%{$term}%")
                ->orWhere('blocked_by_name', 'like', "%{$term}%");
        });
    }

    /**
     * Narrow the query to a state filter used by the table dropdown.
     */
    public function scopeFilterState(Builder $query, ?string $state): Builder
    {
        return match ($state) {
            'active' => $query->active(),
            'expired' => $query->where('is_active', true)
                ->whereNotNull('blocked_until')
                ->where('blocked_until', '<=', now()),
            'inactive' => $query->where('is_active', false),
            default => $query,
        };
    }

    /**
     * Whether the temporary block window has passed.
     */
    public function isExpired(): bool
    {
        return $this->blocked_until !== null && $this->blocked_until->isPast();
    }

    /**
     * Whether the entry still rejects requests right now.
     */
    public function isCurrentlyBlocking(): bool
    {
        return $this->is_active && ! $this->isExpired();
    }

    /**
     * Indonesian label for the entry state.
     */
    public function statusLabel(): string
    {
        return match (true) {
            ! $this->is_active => 'Nonaktif',
            $this->isExpired() => 'Kedaluwarsa',
            $this->blocked_until !== null => 'Aktif (sementara)',
            default => 'Aktif (permanen)',
        };
    }

    /**
     * Flux badge color matching the entry state.
     */
    public function statusColor(): string
    {
        return match (true) {
            ! $this->is_active => 'zinc',
            $this->isExpired() => 'amber',
            $this->blocked_until !== null => 'blue',
            default => 'red',
        };
    }

    /**
     * Count a request rejected by the middleware.
     */
    public function registerHit(): void
    {
        $this->increment('hits', 1, ['last_hit_at' => now()]);
    }
}
