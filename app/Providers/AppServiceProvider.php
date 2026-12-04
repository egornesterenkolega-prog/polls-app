<?php

namespace App\Providers;

use App\Models\ApiToken;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\ShortLink;
use App\Observers\AuditObserver;
use App\Policies;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Category::class, Policies\CategoryPolicy::class);
        Gate::policy(Poll::class, Policies\PollPolicy::class);
        Gate::policy(ShortLink::class, Policies\ShortLinkPolicy::class);
        Gate::policy(PollResponse::class, Policies\PollResponsePolicy::class);
        Gate::policy(ApiToken::class, Policies\ApiTokenPolicy::class);
        Gate::policy(AuditLog::class, Policies\AuditLogPolicy::class);

        foreach ([Category::class, Poll::class, Question::class, QuestionOption::class,
            ShortLink::class, PollResponse::class, ApiToken::class] as $model) {
            $model::observe(AuditObserver::class);
        }

        // Не более 10 отправок формы в минуту с одного IP по всем опросам.
        RateLimiter::for('survey-submit', fn (Request $r) => Limit::perMinute(config('polls.submit_per_minute'))->by($r->ip()));

        // Не более 60 запросов в минуту на токен.
        RateLimiter::for('api-stats', function (Request $r) {
            $token = $r->attributes->get('api_token');

            return Limit::perMinute(config('polls.api_per_minute'))->by($token ? 'token:'.$token->id : 'ip:'.$r->ip());
        });
    }
}
