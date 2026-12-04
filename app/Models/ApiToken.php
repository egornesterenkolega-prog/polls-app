<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApiToken extends Model
{
    protected $fillable = ['user_id', 'name', 'token_hash', 'last_used_at', 'revoked_at'];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public static function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }

    /** Создаёт токен и возвращает [модель, открытый токен]. Открытый токен в БД не хранится. */
    public static function issue(User $user, string $name): array
    {
        $plain = Str::random(40);
        $token = static::create([
            'user_id' => $user->id,
            'name' => $name,
            'token_hash' => static::hash($plain),
        ]);

        return [$token, $plain];
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }
}
