<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PollResponse extends Model
{
    protected $table = 'responses';

    public $timestamps = false;

    // is_excluded не fillable: меняется только отдельным действием администратора.
    protected $fillable = [
        'poll_id', 'short_link_id', 'link_name', 'link_code', 'form_issue_id', 'ip', 'user_agent',
        'issued_at', 'submitted_at', 'duration_seconds', 'is_suspicious', 'snapshot',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'submitted_at' => 'datetime',
            'is_suspicious' => 'boolean',
            'is_excluded' => 'boolean',
            'snapshot' => 'array',
        ];
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(Poll::class)->withTrashed();
    }

    public function shortLink(): BelongsTo
    {
        return $this->belongsTo(ShortLink::class)->withTrashed();
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ResponseAnswer::class, 'response_id');
    }
}
