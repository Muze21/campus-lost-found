<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Report extends Model
{
    use HasFactory;

    // Valid types
    public const TYPE_LOST = 'lost';
    public const TYPE_FOUND = 'found';
    public const TYPES = [self::TYPE_LOST, self::TYPE_FOUND];

    // Valid statuses
    public const STATUS_OPEN = 'open';
    public const STATUS_CLAIMED = 'claimed';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_CLOSED = 'closed';
    public const STATUSES = [self::STATUS_OPEN, self::STATUS_CLAIMED, self::STATUS_RESOLVED, self::STATUS_CLOSED];

    // Valid categories
    public const CATEGORIES = [
        'electronics', 'clothing', 'accessories', 'documents',
        'keys', 'bags', 'books', 'sports', 'personal_items', 'other',
    ];

    // Allowed state transitions
    public const ALLOWED_TRANSITIONS = [
        self::STATUS_OPEN => [self::STATUS_CLAIMED, self::STATUS_RESOLVED, self::STATUS_CLOSED],
        self::STATUS_CLAIMED => [self::STATUS_OPEN, self::STATUS_RESOLVED, self::STATUS_CLOSED],
        self::STATUS_RESOLVED => [self::STATUS_CLOSED],
        self::STATUS_CLOSED => [], // Terminal state
    ];

    protected $fillable = [
        'user_id', 'type', 'title', 'description', 'category', 'location',
        'contact_phone', 'latitude', 'longitude', 'date_occurred', 'image_path', 'status',
        'is_anonymous', 'anonymous_token', 'edit_token', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'date_occurred' => 'date',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_anonymous' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Check if a state transition is valid.
     */
    public function canTransitionTo(string $newStatus): bool
    {
        return in_array($newStatus, self::ALLOWED_TRANSITIONS[$this->status] ?? [], true);
    }

    /**
     * Transition to a new status with validation.
     *
     * @throws \InvalidArgumentException
     */
    public function transitionTo(string $newStatus): void
    {
        if (!$this->canTransitionTo($newStatus)) {
            throw new \InvalidArgumentException(
                "Cannot transition report from '{$this->status}' to '{$newStatus}'."
            );
        }
        $this->status = $newStatus;
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public function isClaimable(): bool
    {
        return $this->type === self::TYPE_FOUND && $this->status === self::STATUS_OPEN;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    // Relationships

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class);
    }

    public function lostMatches(): HasMany
    {
        return $this->hasMany(ReportMatch::class, 'lost_report_id');
    }

    public function foundMatches(): HasMany
    {
        return $this->hasMany(ReportMatch::class, 'found_report_id');
    }

    /**
     * Get all matches for this report regardless of type.
     */
    public function matches(): HasMany
    {
        if ($this->type === self::TYPE_LOST) {
            return $this->lostMatches();
        }
        return $this->foundMatches();
    }

    // Scopes

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_OPEN);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_OPEN, self::STATUS_CLAIMED]);
    }

    public function scopeNotExpired(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
        });
    }

    /**
     * Search scope for keyword, category, location, date range, and status filters.
     */
    public function scopeSearch(Builder $query, array $filters): Builder
    {
        if (!empty($filters['keyword'])) {
            $keyword = '%' . $filters['keyword'] . '%';
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', $keyword)
                  ->orWhere('description', 'like', $keyword)
                  ->orWhere('location', 'like', $keyword);
            });
        }

        if (!empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (!empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (!empty($filters['location'])) {
            $location = '%' . $filters['location'] . '%';
            $query->where('location', 'like', $location);
        }

        if (!empty($filters['date_from'])) {
            $query->where('date_occurred', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('date_occurred', '<=', $filters['date_to']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query;
    }

    public function scopeOrderByRelevance(Builder $query, string $sort = 'newest'): Builder
    {
        return match ($sort) {
            'oldest' => $query->orderBy('date_occurred', 'asc'),
            'title' => $query->orderBy('title', 'asc'),
            default => $query->orderBy('date_occurred', 'desc'),
        };
    }
}
