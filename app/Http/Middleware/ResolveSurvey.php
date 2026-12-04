<?php

namespace App\Http\Middleware;

use App\Services\SurveyGate;
use Closure;
use Illuminate\Http\Request;

/** Применяет проверки из п. 5 ТЗ до валидации и контроллера (и для GET, и для POST). */
class ResolveSurvey
{
    public function __construct(private SurveyGate $gate)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        $code = (string) $request->route('code');

        // После успешной отправки (Post/Redirect/Get) один раз показываем благодарность.
        if ($request->isMethod('GET') && $request->session()->get('thanks') === $code) {
            return response()->view('public.message', [
                'title' => 'Спасибо за прохождение опроса',
                'message' => 'Спасибо за прохождение опроса',
            ]);
        }

        $state = $this->gate->check($code, $request);

        if ($state->kind === 'not_found') {
            abort(404);
        }

        if (! $state->isForm()) {
            return response()->view('public.message', [
                'title' => $state->message,
                'message' => $state->message,
            ], $state->http);
        }

        $request->attributes->set('survey', $state);

        return $next($request);
    }
}
