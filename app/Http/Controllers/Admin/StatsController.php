<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Services\StatsService;
use App\Support\ResponseFilters;
use Illuminate\Http\Request;

class StatsController extends Controller
{
    public function show(Request $request, Poll $poll, StatsService $stats)
    {
        $this->authorize('viewAny', Poll::class);

        $filters = ResponseFilters::clean($request->query());

        return view('admin.stats.show', [
            'poll' => $poll,
            'stats' => $stats->forPoll($poll, $filters),
            'filters' => $filters,
            'links' => $poll->shortLinks()->withTrashed()->orderBy('name')->get(),
        ]);
    }
}
