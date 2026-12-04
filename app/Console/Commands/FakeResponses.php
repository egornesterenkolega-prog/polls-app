<?php

namespace App\Console\Commands;

use App\Models\Poll;
use App\Models\Question;
use App\Models\ShortLink;
use App\Services\ShortLinkService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FakeResponses extends Command
{
    protected $signature = 'polls:fake-responses {poll : ID опроса} {count : Количество прохождений}';

    protected $description = 'Генерирует корректные случайные ответы (для проверки экспорта и статистики)';

    private const AGENTS = [
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0 Safari/537.36',
        'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) AppleWebKit/605.1.15 Safari/605.1.15',
        'Mozilla/5.0 (X11; Linux x86_64; rv:121.0) Gecko/20100101 Firefox/121.0',
        'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148 Safari/604.1',
    ];

    public function handle(ShortLinkService $links): int
    {
        $poll = Poll::with('questions.options')->find($this->argument('poll'));
        $count = (int) $this->argument('count');

        if (! $poll || $count < 1 || $poll->questions->isEmpty()) {
            $this->error('Опрос не найден, пуст или неверное количество.');

            return self::FAILURE;
        }

        $link = $poll->shortLinks()->first() ?? $links->create($poll, ['name' => 'Тестовые ответы']);

        $snapshot = json_encode(['questions' => $poll->questions->map(fn (Question $q) => [
            'id' => $q->id, 'type' => $q->type, 'text' => $q->text, 'is_required' => $q->is_required,
            'scale_max' => $q->scale_max,
            'options' => $q->options->map(fn ($o) => ['id' => $o->id, 'text' => $o->text])->all(),
        ])->all()], JSON_UNESCAPED_UNICODE);

        $nextResponse = (int) DB::table('responses')->max('id') + 1;
        $nextAnswer = (int) DB::table('response_answers')->max('id') + 1;
        $minSeconds = config('polls.seconds_per_question') * $poll->questions->count();

        $bar = $this->output->createProgressBar($count);
        for ($done = 0; $done < $count; $done += 500) {
            $batch = min(500, $count - $done);
            $responses = $answers = $answerOptions = [];

            for ($i = 0; $i < $batch; $i++) {
                $submitted = now()->subSeconds(random_int(0, 30 * 86400));
                $duration = random_int(2, 400);
                $rid = $nextResponse++;
                $responses[] = [
                    'id' => $rid, 'poll_id' => $poll->id, 'short_link_id' => $link->id,
                    'link_name' => $link->name, 'link_code' => $link->code, 'form_issue_id' => null,
                    'ip' => random_int(1, 223).'.'.random_int(0, 255).'.'.random_int(0, 255).'.'.random_int(1, 254),
                    'user_agent' => self::AGENTS[array_rand(self::AGENTS)],
                    'issued_at' => $submitted->copy()->subSeconds($duration), 'submitted_at' => $submitted,
                    'duration_seconds' => $duration, 'is_suspicious' => $duration < $minSeconds,
                    'is_excluded' => false, 'snapshot' => $snapshot,
                ];

                foreach ($poll->questions as $q) {
                    if (! $q->is_required && random_int(1, 5) === 1) {
                        continue; // пропуск необязательного вопроса
                    }
                    $aid = $nextAnswer++;
                    $row = ['id' => $aid, 'response_id' => $rid, 'question_id' => $q->id, 'value_number' => null, 'value_text' => null];

                    if ($q->type === Question::SINGLE) {
                        $answerOptions[] = ['response_answer_id' => $aid, 'option_id' => $q->options->random()->id];
                    } elseif ($q->type === Question::MULTIPLE) {
                        $take = random_int($q->min_choices, $q->max_choices);
                        foreach ($q->options->random($take) as $o) {
                            $answerOptions[] = ['response_answer_id' => $aid, 'option_id' => $o->id];
                        }
                    } elseif ($q->type === Question::SCALE) {
                        $row['value_number'] = random_int(1, $q->scale_max);
                    } else {
                        $row['value_text'] = 'Тестовый ответ №'.random_int(1, 99999);
                    }
                    $answers[] = $row;
                }
                $bar->advance();
            }

            DB::transaction(function () use ($responses, $answers, $answerOptions) {
                DB::table('responses')->insert($responses);
                foreach (array_chunk($answers, 1000) as $chunk) {
                    DB::table('response_answers')->insert($chunk);
                }
                foreach (array_chunk($answerOptions, 1000) as $chunk) {
                    DB::table('response_answer_options')->insert($chunk);
                }
            });
        }
        $bar->finish();
        $this->newLine();
        $this->info("Создано прохождений: $count (ссылка {$link->code}).");

        return self::SUCCESS;
    }
}
