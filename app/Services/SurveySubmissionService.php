<?php

namespace App\Services;

use App\Models\FormIssue;
use App\Models\PollResponse;
use App\Models\ResponseAnswer;
use App\Models\ShortLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Выдача формы и атомарное сохранение прохождения. */
class SurveySubmissionService
{
    public function __construct(private SurveyGate $gate)
    {
    }

    /** Находит ещё не использованную выдачу формы для этого браузера или создаёт новую. */
    public function issueFor(SurveyState $state, ?string $cookieToken): FormIssue
    {
        $link = $state->link;

        if ($cookieToken) {
            $issue = FormIssue::where('token', $cookieToken)
                ->where('short_link_id', $link->id)
                ->whereNull('used_at')
                ->first();
            if ($issue) {
                return $issue; // тот же порядок вариантов при перезагрузке и ошибке валидации
            }
        }

        $poll = $state->poll->load('questions.options');
        $order = null;
        if ($poll->shuffle_options) {
            $order = [];
            foreach ($poll->questions as $q) {
                if ($q->options->isNotEmpty()) {
                    $order[$q->id] = $q->options->pluck('id')->shuffle()->values()->all();
                }
            }
        }

        return FormIssue::create([
            'short_link_id' => $link->id,
            'token' => Str::random(48),
            'issued_at' => now(), // момент выдачи фиксирует сервер
            'option_order' => $order,
        ]);
    }

    /** Увеличивает счётчик переходов, но не чаще раза в 30 минут на браузер. */
    public function registerVisit(ShortLink $link, bool $alreadyCounted): bool
    {
        if ($alreadyCounted) {
            return false;
        }
        ShortLink::whereKey($link->id)->increment('opens_count');

        return true;
    }

    /**
     * Проверка лимита и сохранение - в одной транзакции с блокировкой строки ссылки:
     * две одновременные отправки при лимите 1 дадут ровно одно прохождение.
     *
     * @return array{0:string,1:?SurveyState} [результат, состояние при блокировке]
     */
    public function submit(int $linkId, string $token, array $answers, Request $request): array
    {
        return DB::transaction(function () use ($linkId, $token, $answers, $request) {
            $link = ShortLink::withTrashed()->whereKey($linkId)->lockForUpdate()->first();
            $issue = $link
                ? FormIssue::where('token', $token)->where('short_link_id', $link->id)->lockForUpdate()->first()
                : null;

            if (! $issue) {
                return ['invalid', null];
            }
            if ($issue->used_at !== null) {
                return ['duplicate', null]; // повторная отправка той же формы
            }

            $state = $this->gate->evaluate($link); // повторная проверка уже под блокировкой
            if (! $state->isForm()) {
                return ['blocked', $state];
            }

            $poll = $state->poll->load('questions.options');
            $order = $issue->option_order ?? [];
            $now = now();
            $duration = max(0, $now->getTimestamp() - $issue->issued_at->getTimestamp());

            $snapshot = ['questions' => []];
            foreach ($poll->questions as $q) {
                $options = $q->options;
                if (isset($order[$q->id])) {
                    $options = $options->sortBy(fn ($o) => array_search($o->id, $order[$q->id]))->values();
                }
                $snapshot['questions'][] = [
                    'id' => $q->id,
                    'type' => $q->type,
                    'text' => $q->text,
                    'is_required' => $q->is_required,
                    'scale_max' => $q->scale_max,
                    'options' => $options->map(fn ($o) => ['id' => $o->id, 'text' => $o->text])->all(),
                ];
            }

            $response = PollResponse::create([
                'poll_id' => $poll->id,
                'short_link_id' => $link->id,
                'link_name' => $link->name,
                'link_code' => $link->code,
                'form_issue_id' => $issue->id,
                'ip' => (string) $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 512),
                'issued_at' => $issue->issued_at,
                'submitted_at' => $now,
                'duration_seconds' => $duration,
                'is_suspicious' => $duration < config('polls.seconds_per_question') * $poll->questions->count(),
                'snapshot' => $snapshot,
            ]);

            foreach ($answers as $questionId => $a) {
                $answer = ResponseAnswer::create([
                    'response_id' => $response->id,
                    'question_id' => $questionId,
                    'value_number' => $a['number'] ?? null,
                    'value_text' => $a['text'] ?? null,
                ]);
                foreach ($a['options'] ?? [] as $optionId) {
                    $answer->selectedOptions()->create(['option_id' => $optionId]);
                }
            }

            $issue->update(['used_at' => $now]);

            return ['created', $state];
        });
    }
}
