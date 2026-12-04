<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['title', 'title_key'];

    /** Ключ уникальности: без регистра и пробелов по краям. */
    public static function makeKey(string $title): string
    {
        return mb_strtolower(trim($title));
    }

    public function polls(): HasMany
    {
        return $this->hasMany(Poll::class);
    }
}
