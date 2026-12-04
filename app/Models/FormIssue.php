<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FormIssue extends Model
{
    public $timestamps = false;

    protected $fillable = ['short_link_id', 'token', 'issued_at', 'used_at', 'option_order'];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'used_at' => 'datetime',
            'option_order' => 'array',
        ];
    }
}
