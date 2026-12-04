<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Services\ResponseExporter;
use App\Support\ResponseFilters;
use Illuminate\Http\Request;

class ResponseController extends Controller
{
    public function index(Request $request, Poll $poll)
    {
        $this->authorize('viewAny', PollResponse::class);

        $filters = ResponseFilters::clean($request->query());
        $responses = ResponseFilters::apply($poll->responses()->getQuery(), $filters)
            ->with('shortLink') // withTrashed - чтобы показать «ссылка удалена» без N+1
            ->orderByDesc('submitted_at')->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.responses.index', [
            'poll' => $poll,
            'responses' => $responses,
            'filters' => $filters,
            'links' => $poll->shortLinks()->withTrashed()->orderBy('name')->get(),
        ]);
    }

    public function show(Poll $poll, PollResponse $response)
    {
        $this->authorize('view', $response);

        $response->load('answers.selectedOptions');

        return view('admin.responses.show', compact('poll', 'response'));
    }

    public function toggleExclusion(Poll $poll, PollResponse $response)
    {
        $this->authorize('update', $response);
        // is_excluded не fillable (защита от mass assignment) - меняем явно.
        $response->forceFill(['is_excluded' => ! $response->is_excluded])->save();

        return back()->with('success', $response->is_excluded ? 'Прохождение исключено из статистики.' : 'Отметка «исключено» снята.');
    }

    public function export(Request $request, Poll $poll, ResponseExporter $exporter)
    {
        $this->authorize('viewAny', PollResponse::class);

        return $exporter->stream($poll, ResponseFilters::clean($request->query()));
    }
}
