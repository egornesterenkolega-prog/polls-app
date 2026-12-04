<?php

namespace App\Http\Controllers;

use App\Http\Requests\Public\SubmitSurveyRequest;
use App\Services\SurveyGate;
use App\Services\SurveySubmissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class SurveyController extends Controller
{
    public function __construct(private SurveySubmissionService $service)
    {
    }

    public function show(Request $request, string $code)
    {
        $state = $request->attributes->get('survey');
        $link = $state->link;

        // Каждое открытие формы - переход, но повторные открытия тем же браузером в течение 30 минут не считаются.
        $visitCookie = 'visit_'.$link->id;
        if ($this->service->registerVisit($link, (bool) $request->cookie($visitCookie))) {
            Cookie::queue($visitCookie, '1', config('polls.visit_dedupe_minutes'));
        }

        $issue = $this->service->issueFor($state, $request->cookie('issue_'.$link->id));
        Cookie::queue('issue_'.$link->id, $issue->token, 60 * 24 * 7);

        $poll = $state->poll->load('questions.options');
        $order = $issue->option_order ?? [];

        // Порядок вариантов фиксируется на сервере (вариант D).
        $questions = $poll->questions->map(function ($q) use ($order) {
            if (isset($order[$q->id])) {
                $q->setRelation('options', $q->options->sortBy(fn ($o) => array_search($o->id, $order[$q->id]))->values());
            }

            return $q;
        });

        return view('public.form', [
            'poll' => $poll,
            'questions' => $questions,
            'token' => $issue->token,
            'code' => $code,
        ]);
    }

    public function submit(SubmitSurveyRequest $request, string $code)
    {
        $state = $request->attributes->get('survey');

        [$result, $blocked] = $this->service->submit(
            $state->link->id, $request->validated('form_token'), $request->answers(), $request
        );

        // Post/Redirect/Get: обновление страницы не отправляет форму повторно.
        if ($result === 'created') {
            Cookie::queue(cookie()->forever(SurveyGate::doneCookie($state->link), '1'));
            Cookie::queue(Cookie::forget('issue_'.$state->link->id));

            return redirect()->route('survey.show', $code)->with('thanks', $code);
        }

        if ($result === 'blocked') {
            return response()->view('public.message', [
                'title' => $blocked->message, 'message' => $blocked->message,
            ], $blocked->http);
        }

        if ($result === 'invalid') {
            return redirect()->route('survey.show', $code)
                ->withErrors(['form' => 'Форма устарела. Заполните её ещё раз.']);
        }

        return redirect()->route('survey.show', $code); // duplicate
    }
}
