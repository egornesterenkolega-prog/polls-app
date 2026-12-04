<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShortLink extends Model
{
    use SoftDeletes;

    public const ACTIVE = 'active';
    public const INACTIVE = 'inactive';
    public const EXPIRED = 'expired';
    public const EXHAUSTED = 'exhausted';

    public const STATUS_LABELS = [
        self::ACTIVE => 'активна',
        self::INACTIVE => 'неактивна',
        self::EXPIRED => 'истёк срок',
        self::EXHAUSTED => 'лимит исчерпан',
    ];

    protected $fillable = ['poll_id', 'name', 'code', 'max_uses', 'expires_at', 'is_active'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
            'max_uses' => 'integer',
            'opens_count' => 'integer',
        ];
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class)->withTrashed();
    }

    public function responses(): HasMany
    {
        return $this->hasMany(PollResponse::class);
    }

    public function url(): string
    {
        // Адрес берётся из текущего запроса (а не из APP_URL), чтобы ссылка работала при любом способе запуска.
        return url('/'.$this->code);
    }

    public function isExpiredAt(\DateTimeInterface $now): bool
    {
        return $this->expires_at !== null && $this->expires_at->lte($now);
    }

    /** Статус для списка. Требует responses_count (withCount). */
    public function statusKey(\DateTimeInterface $now, ?int $completions = null): string
    {
        $completions ??= (int) ($this->responses_count ?? 0);

        if (! $this->is_active) {
            return self::INACTIVE;
        }
        if ($this->isExpiredAt($now)) {
            return self::EXPIRED;
        }
        if ($this->max_uses !== null && $completions >= $this->max_uses) {
            return self::EXHAUSTED;
        }

        return self::ACTIVE;
    }
}
