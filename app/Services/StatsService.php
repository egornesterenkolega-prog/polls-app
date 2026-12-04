<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\Question;
use App\Support\Percent;
use App\Support\ResponseFilters;
use Illuminate\Support\Facades\DB;

/**
 * Статистика опроса. Всё считается средствами SQL (GROUP BY / COUNT),
 * число запросов не зависит от числа вопросов и ответов.
 */
class StatsService
{
    public function forPoll(Poll $poll, array $filters = []): array
    {
        $f = ResponseFilters::clean($filters);

        $questions = $poll->questions()->with('options')->get(); // 2 запроса

        $total = $this->responsesBase($poll, $f)->count();

        $answered = $this->answersBase($poll, $f)
            ->groupBy('a.question_id')
            ->select('a.question_id', DB::raw('COUNT(*) as c'))
            ->pluck('c', 'question_id');

        $optionCounts = $this->answersBase($poll, $f)
            ->join('response_answer_options as ao', 'ao.response_answer_id', '=', 'a.id')
            ->groupBy('ao.option_id')
            ->select('ao.option_id', DB::raw('COUNT(*) as c'))
            ->pluck('c', 'option_id');

        $scaleRows = $this->answersBase($poll, $f)
            ->whereNotNull('a.value_number')
            ->groupBy('a.question_id', 'a.value_number')
            ->select('a.question_id', 'a.value_number', DB::raw('COUNT(*) as c'))
            ->get()
            ->groupBy('question_id');

        $latest = $this->latestTexts($poll, $f)->groupBy('question_id');

        $result = [];
        foreach ($questions as $q) {
            $n = (int) ($answered[$q->id] ?? 0);
            $item = [
                'id' => $q->id,
                'type' => $q->type,
                'text' => $q->text,
                'is_required' => (bool) $q->is_required,
                'answered' => $n,
                'skipped' => $total - $n,
            ];

            if ($q->type === Question::SINGLE || $q->type === Question::MULTIPLE) {
                $counts = [];
                foreach ($q->options as $o) {
                    $counts[$o->id] = (int) ($optionCounts[$o->id] ?? 0);
                }
                $percents = $q->type === Question::SINGLE
                    ? Percent::largestRemainder($counts)
                    : array_map(fn ($c) => $n > 0 ? (int) round($c * 100 / $n) : 0, $counts);

                $item['options'] = $q->options->map(fn ($o) => [
                    'id' => $o->id,
                    'text' => $o->text,
                    'count' => $counts[$o->id],
                    'percent' => $percents[$o->id],
                ])->all();
            } elseif ($q->type === Question::SCALE) {
                $dist = [];
                for ($i = 1; $i <= (int) $q->scale_max; $i++) {
                    $dist[$i] = 0;
                }
                foreach ($scaleRows[$q->id] ?? [] as $row) {
                    $dist[(int) $row->value_number] = (int) $row->c;
                }
                $item['distribution'] = $dist;
                $item['average'] = $this->average($dist);
                $item['median'] = $this->median($dist);
            } else {
                $item['latest'] = collect($latest[$q->id] ?? [])->pluck('value_text')->all();
            }

            $result[] = $item;
        }

        return [
            'poll' => [
                'id' => $poll->id,
                'title' => $poll->title,
                'status' => $poll->status,
                'responses_count' => $total,
            ],
            'questions' => $result,
        ];
    }

    private function responsesBase(Poll $poll, array $f)
    {
        $q = DB::table('responses as r')->where('r.poll_id', $poll->id)->where('r.is_excluded', false);

        return ResponseFilters::apply($q, $f, 'r.');
    }

    private function answersBase(Poll $poll, array $f)
    {
        $q = DB::table('response_answers as a')
            ->join('responses as r', 'r.id', '=', 'a.response_id')
            ->where('r.poll_id', $poll->id)
            ->where('r.is_excluded', false);

        return ResponseFilters::apply($q, $f, 'r.');
    }

    /** 10 последних текстовых ответов на каждый вопрос - одним запросом (оконная функция). */
    private function latestTexts(Poll $poll, array $f)
    {
        $sub = $this->answersBase($poll, $f)
            ->whereNotNull('a.value_text')
            ->select('a.question_id', 'a.value_text', DB::raw('ROW_NUMBER() OVER (PARTITION BY a.question_id ORDER BY a.id DESC) as rn'));

        return DB::query()->fromSub($sub, 't')->where('t.rn', '<=', 10)
            ->orderBy('t.question_id')->orderBy('t.rn')->get();
    }

    private function average(array $dist): ?float
    {
        $n = array_sum($dist);
        if ($n === 0) {
            return null;
        }
        $sum = 0;
        foreach ($dist as $value => $count) {
            $sum += $value * $count;
        }

        return round($sum / $n, 2);
    }

    /** Медиана по распределению (без загрузки отдельных ответов). */
    private function median(array $dist): int|float|null
    {
        $n = array_sum($dist);
        if ($n === 0) {
            return null;
        }
        $kth = function (int $k) use ($dist) {
            $acc = 0;
            foreach ($dist as $value => $count) {
                $acc += $count;
                if ($acc >= $k) {
                    return $value;
                }
            }

            return array_key_last($dist);
        };

        if ($n % 2 === 1) {
            return $kth(intdiv($n + 1, 2));
        }
        $m = ($kth(intdiv($n, 2)) + $kth(intdiv($n, 2) + 1)) / 2;

        return $m == (int) $m ? (int) $m : $m;
    }

    /** Фиксированная структура для REST API (п. 9 ТЗ). */
    public function toApi(array $stats): array
    {
        $questions = [];
        foreach ($stats['questions'] as $q) {
            $row = ['id' => $q['id'], 'type' => $q['type'], 'text' => $q['text'], 'answered' => $q['answered']];
            if (isset($q['options'])) {
                $row['options'] = array_map(fn ($o) => [
                    'id' => $o['id'], 'text' => $o['text'], 'count' => $o['count'], 'percent' => $o['percent'],
                ], $q['options']);
            } elseif ($q['type'] === Question::SCALE) {
                $row['average'] = $q['average'];
                $row['median'] = $q['median'];
                $row['distribution'] = (object) array_combine(
                    array_map('strval', array_keys($q['distribution'])),
                    array_values($q['distribution'])
                );
            }
            $questions[] = $row;
        }

        return ['poll' => $stats['poll'], 'questions' => $questions];
    }
}
