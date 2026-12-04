<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\ShortLink;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class ShortLinkService
{
    public function __construct(private ShortCodeGenerator $generator)
    {
    }

    /** При коллизии кода генерация повторяется (не более 5 попыток). */
    public function create(Poll $poll, array $data): ShortLink
    {
        $max = config('polls.code_max_attempts');

        for ($attempt = 1; $attempt <= $max; $attempt++) {
            $code = $this->generator->generate();

            // Код уникален во всей системе, включая удалённые ссылки.
            if (ShortLink::withTrashed()->where('code', $code)->exists()) {
                continue;
            }

            try {
                return ShortLink::create([
                    'poll_id' => $poll->id,
                    'name' => $data['name'],
                    'code' => $code,
                    'max_uses' => $data['max_uses'] ?? null,
                    'expires_at' => $data['expires_at'] ?? null,
                    'is_active' => true,
                ]);
            } catch (UniqueConstraintViolationException) {
                // гонка: код заняли между проверкой и вставкой - пробуем снова
            }
        }

        throw ValidationException::withMessages([
            'name' => 'Не удалось сгенерировать уникальный код ссылки. Повторите попытку.',
        ]);
    }
}
