<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Models\PollResponse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

/**
 * Централизованный журнал: наблюдатель на моделях, а не код в контроллерах.
 * Пишет только действия авторизованных пользователей админ-панели.
 */
class AuditObserver
{
    private const IGNORED = ['updated_at', 'created_at', 'remember_token', 'opens_count', 'token_hash', 'password'];

    public function created(Model $model): void
    {
        // Прохождения опросов создаются анонимами, это не действие админ-панели.
        if ($model instanceof PollResponse) {
            return;
        }
        $this->write('created', $model, null, Arr::except($model->getAttributes(), self::IGNORED));
    }

    public function updated(Model $model): void
    {
        $changes = Arr::except($model->getChanges(), self::IGNORED);
        if ($changes === []) {
            return;
        }
        $old = Arr::only($model->getOriginal(), array_keys($changes));

        $this->write('updated', $model, $old, $changes);
    }

    public function deleted(Model $model): void
    {
        $this->write('deleted', $model, Arr::except($model->getAttributes(), self::IGNORED), null);
    }

    private function write(string $action, Model $model, ?array $old, ?array $new): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        AuditLog::create([
            'user_id' => $user->id,
            'user_login' => $user->login,
            'ip' => request()->ip(),
            'action' => $action,
            'entity_type' => $model->getTable(),
            'entity_id' => $model->getKey(),
            'old_values' => $old,
            'new_values' => $new,
        ]);
    }
}
