<?php

namespace App\Support;

/** Общие фильтры списка ответов, CSV и статистики (ссылка, период «с — по», подозрительные). */
class ResponseFilters
{
    public static function clean(array $input): array
    {
        return [
            'link_id' => ! empty($input['link_id']) ? (int) $input['link_id'] : null,
            'from' => ! empty($input['from']) ? $input['from'] : null,
            'to' => ! empty($input['to']) ? $input['to'] : null,
            'suspicious' => ! empty($input['suspicious']),
        ];
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $query
     * @param  string  $prefix  алиас таблицы responses, например "r."
     */
    public static function apply($query, array $f, string $prefix = '')
    {
        if (! empty($f['link_id'])) {
            $query->where($prefix.'short_link_id', $f['link_id']);
        }
        // Границы дат - в часовом поясе варианта, а не в UTC.
        if (! empty($f['from'])) {
            $query->where($prefix.'submitted_at', '>=', Tz::startOfDay($f['from']));
        }
        if (! empty($f['to'])) {
            $query->where($prefix.'submitted_at', '<=', Tz::endOfDay($f['to']));
        }
        if (! empty($f['suspicious'])) {
            $query->where($prefix.'is_suspicious', true);
        }

        return $query;
    }
}
