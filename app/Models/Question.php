<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    public const SINGLE = 'single';
    public const MULTIPLE = 'multiple';
    public const SCALE = 'scale';
    public const TEXT = 'text';

    public const TYPES = [
        self::SINGLE => 'Один вариант',
        self::MULTIPLE => 'Несколько вариантов',
        self::SCALE => 'Шкала',
        self::TEXT => 'Свободный ответ',
    ];

    protected $fillable = [
        'poll_id', 'type', 'text', 'is_required', 'position', 'min_choices', 'max_choices', 'scale_max',
    ];

    protected function casts(): array
    {
        return ['is_required' => 'boolean'];
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('position');
    }

    public function hasOptions(): bool
    {
        return in_array($this->type, [self::SINGLE, self::MULTIPLE], true);
    }
}
