<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\ShortLink;
use App\Support\Tz;
use Illuminate\Http\Request;

/**
 * Проверка условий прохождения СТРОГО в порядке строк таблицы из ТЗ (п. 5);
 * при первом сработавшем условии возвращается соответствующий код.
 */
class SurveyGate
{
    public function check(string $code, ?Request $request = null): SurveyState
    {
        $link = ShortLink::withTrashed()->where('code', $code)->first();

        return $this->evaluate($link, $request);
    }

    public function evaluate(?ShortLink $link, ?Request $request = null): SurveyState
    {
        $poll = $link?->poll; // withTrashed
        $now = now();

        // 1. Код не существует или опрос - черновик -> 404
        if (! $link || ! $poll || $poll->status === Poll::DRAFT) {
            return new SurveyState('not_found', 404);
        }

        // 2. Ссылка удалена или опрос удалён -> 410
        if ($link->trashed() || $poll->trashed()) {
            return new SurveyState('gone', 410, 'Опрос больше не доступен', $link, $poll);
        }

        // 3. Ссылка деактивирована или истёк срок -> 403
        if (! $link->is_active || $link->isExpiredAt($now)) {
            return new SurveyState('invalid', 403, 'Ссылка недействительна', $link, $poll);
        }

        // 4. Опрос закрыт или вне периода проведения -> 403
        if ($poll->status === Poll::CLOSED || $poll->isBeforeStart($now) || $poll->isAfterEnd($now)) {
            $message = 'Опрос не проводится';
            if ($poll->isBeforeStart($now)) {
                $message .= '. Начало: '.Tz::format($poll->starts_at);
            }

            return new SurveyState('not_running', 403, $message, $link, $poll);
        }

        // 5. Лимит прохождений по ссылке исчерпан -> 403
        if ($link->max_uses !== null && $link->responses()->count() >= $link->max_uses) {
            return new SurveyState('limit', 403, 'Лимит прохождений исчерпан', $link, $poll);
        }

        // 6. Этот браузер уже прошёл опрос по этой ссылке -> 200
        if ($request && $request->cookie(self::doneCookie($link))) {
            return new SurveyState('done', 200, 'Вы уже прошли этот опрос', $link, $poll);
        }

        // 7. Все проверки пройдены -> форма
        return new SurveyState(SurveyState::FORM, 200, null, $link, $poll);
    }

    public static function doneCookie(ShortLink $link): string
    {
        return 'done_'.$link->id;
    }
}
