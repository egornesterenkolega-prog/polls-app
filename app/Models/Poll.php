<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Poll extends Model
{
    use SoftDeletes;

    public const DRAFT = 'draft';
    public const PUBLISHED = 'published';
    public const CLOSED = 'closed';

    public const STATUSES = [
        self::DRAFT => 'Черновик',
        self::PUBLISHED => 'Опубликован',
        self::CLOSED => 'Закрыт',
    ];

    // status намеренно не fillable: защита от mass assignment.
    protected $fillable = ['category_id', 'title', 'description', 'starts_at', 'ends_at', 'shuffle_options'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'shuffle_options' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('position');
    }

    public function shortLinks(): HasMany
    {
        return $this->hasMany(ShortLink::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(PollResponse::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function hasResponses(): bool
    {
        return $this->responses()->exists();
    }

    /** Идёт ли опрос прямо сейчас (статус + период). */
    public function isRunningAt(\DateTimeInterface $now): bool
    {
        if ($this->status !== self::PUBLISHED) {
            return false;
        }

        return ! $this->isBeforeStart($now) && ! $this->isAfterEnd($now);
    }

    public function isBeforeStart(\DateTimeInterface $now): bool
    {
        return $this->starts_at !== null && $this->starts_at->gt($now);
    }

    public function isAfterEnd(\DateTimeInterface $now): bool
    {
        return $this->ends_at !== null && $this->ends_at->lte($now);
    }

    /** Фильтры списка: категория, статус, поиск по заголовку. */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(! empty($filters['category_id']), fn ($q) => $q->where('category_id', (int) $filters['category_id']))
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['q']), function ($q) use ($filters) {
                $like = '%'.addcslashes((string) $filters['q'], '\\%_').'%';

                return $q->where('title', 'like', $like);
            });
    }
}
