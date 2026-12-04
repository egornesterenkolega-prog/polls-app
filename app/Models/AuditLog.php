<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Журнал действий. Записи нельзя изменить или удалить средствами приложения.
 */
class AuditLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Записи журнала неизменяемы.'));
        static::deleting(fn () => throw new \LogicException('Записи журнала нельзя удалять.'));
    }
}
