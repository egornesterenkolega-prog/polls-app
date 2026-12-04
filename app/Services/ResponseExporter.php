<?php

namespace App\Services;

use App\Models\Poll;
use App\Support\ResponseFilters;
use App\Support\Tz;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Потоковый CSV-экспорт порциями: работает на 50 000 прохождений при memory_limit = 128M. */
class ResponseExporter
{
    private const CHUNK = 500;

    public function stream(Poll $poll, array $filters): StreamedResponse
    {
        $f = ResponseFilters::clean($filters);
        $questions = $poll->questions()->get();
        $filename = 'poll-'.$poll->id.'-responses.csv';

        return response()->streamDownload(function () use ($poll, $f, $questions) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM для Excel

            $header = ['ID', 'Короткая ссылка', 'Код ссылки', 'IP', 'User-Agent', 'Дата ('.Tz::name().')',
                'Длительность (мм:сс)', 'Подозрительное', 'Исключено'];
            foreach ($questions as $q) {
                $header[] = $q->text;
            }
            $this->put($out, $header);

            $query = DB::table('responses')->where('poll_id', $poll->id);
            ResponseFilters::apply($query, $f);

            $query->chunkById(self::CHUNK, function ($rows) use ($out, $questions) {
                $ids = $rows->pluck('id')->all();
                $answers = DB::table('response_answers')->whereIn('response_id', $ids)->get();
                $selected = DB::table('response_answer_options')
                    ->whereIn('response_answer_id', $answers->pluck('id')->all())
                    ->get()->groupBy('response_answer_id');
                $answersByResponse = $answers->groupBy('response_id');

                foreach ($rows as $r) {
                    $snapshot = json_decode($r->snapshot, true);
                    $snapQ = collect($snapshot['questions'] ?? [])->keyBy('id');
                    $byQuestion = ($answersByResponse[$r->id] ?? collect())->keyBy('question_id');

                    $line = [
                        $r->id, $r->link_name, $r->link_code, $r->ip, $r->user_agent,
                        Tz::format(\Carbon\Carbon::parse($r->submitted_at, 'UTC'), 'd.m.Y H:i:s'),
                        sprintf('%02d:%02d', intdiv($r->duration_seconds, 60), $r->duration_seconds % 60),
                        $r->is_suspicious ? 'да' : 'нет',
                        $r->is_excluded ? 'да' : 'нет',
                    ];

                    foreach ($questions as $q) {
                        $a = $byQuestion[$q->id] ?? null;
                        if (! $a) {
                            $line[] = '';

                            continue;
                        }
                        if ($a->value_number !== null) {
                            $line[] = $a->value_number;
                        } elseif ($a->value_text !== null) {
                            $line[] = $a->value_text;
                        } else {
                            // Тексты вариантов - те, что видел пользователь в момент прохождения.
                            $texts = collect($snapQ[$q->id]['options'] ?? [])->keyBy('id');
                            $line[] = collect($selected[$a->id] ?? [])
                                ->map(fn ($s) => $texts[$s->option_id]['text'] ?? '')
                                ->implode(' | ');
                        }
                    }
                    $this->put($out, $line);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function put($out, array $line): void
    {
        // Защита от CSV-инъекций формул в Excel.
        $line = array_map(function ($v) {
            $v = (string) $v;

            return $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) && ! is_numeric($v) ? "'".$v : $v;
        }, $line);
        fputcsv($out, $line, ';');
    }
}
