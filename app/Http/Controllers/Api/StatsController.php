<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Services\StatsService;

class StatsController extends Controller
{
    public function show(string $poll, StatsService $stats)
    {
        // Несуществующий или удалённый опрос -> 404 (SoftDeletes исключает удалённые).
        $model = ctype_digit($poll) ? Poll::find((int) $poll) : null;
        abort_if(! $model, 404, 'Poll not found.');

        return response()->json($stats->toApi($stats->forPoll($model)));
    }
}
