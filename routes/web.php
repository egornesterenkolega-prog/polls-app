<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\SurveyController;
use Illuminate\Support\Facades\Route;

/*
| Админ-панель: все URL начинаются с /admin.
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->name('login.submit');

    Route::middleware('auth')->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::redirect('/', '/admin/polls');

        Route::get('categories', [Admin\CategoryController::class, 'index'])->name('categories.index');
        Route::post('categories', [Admin\CategoryController::class, 'store'])->name('categories.store');
        Route::get('categories/{category}/edit', [Admin\CategoryController::class, 'edit'])->name('categories.edit');
        Route::put('categories/{category}', [Admin\CategoryController::class, 'update'])->name('categories.update');
        Route::delete('categories/{category}', [Admin\CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('polls', [Admin\PollController::class, 'index'])->name('polls.index');
        Route::get('polls/trashed', [Admin\PollController::class, 'trashed'])->name('polls.trashed');
        Route::get('polls/create', [Admin\PollController::class, 'create'])->name('polls.create');
        Route::post('polls', [Admin\PollController::class, 'store'])->name('polls.store');
        Route::get('polls/{poll}/edit', [Admin\PollController::class, 'edit'])->name('polls.edit');
        Route::put('polls/{poll}', [Admin\PollController::class, 'update'])->name('polls.update');
        Route::delete('polls/{poll}', [Admin\PollController::class, 'destroy'])->name('polls.destroy');
        Route::post('polls/{poll}/copy', [Admin\PollController::class, 'copy'])->name('polls.copy');
        Route::post('polls/{poll}/status', [Admin\PollController::class, 'status'])->name('polls.status');

        Route::scopeBindings()->group(function () {
            Route::get('polls/{poll}/links', [Admin\ShortLinkController::class, 'index'])->name('polls.links.index');
            Route::post('polls/{poll}/links', [Admin\ShortLinkController::class, 'store'])->name('polls.links.store');
            Route::post('polls/{poll}/links/{shortLink}/toggle', [Admin\ShortLinkController::class, 'toggle'])->name('polls.links.toggle');
            Route::delete('polls/{poll}/links/{shortLink}', [Admin\ShortLinkController::class, 'destroy'])->name('polls.links.destroy');

            // Ответы и статистика доступны и для удалённых опросов (только просмотр).
            Route::get('polls/{poll}/responses', [Admin\ResponseController::class, 'index'])->name('polls.responses.index')->withTrashed();
            Route::get('polls/{poll}/responses/export', [Admin\ResponseController::class, 'export'])->name('polls.responses.export')->withTrashed();
            Route::get('polls/{poll}/responses/{response}', [Admin\ResponseController::class, 'show'])->name('polls.responses.show')->withTrashed();
            Route::post('polls/{poll}/responses/{response}/exclusion', [Admin\ResponseController::class, 'toggleExclusion'])->name('polls.responses.exclusion');
            Route::get('polls/{poll}/stats', [Admin\StatsController::class, 'show'])->name('polls.stats')->withTrashed();
        });

        Route::get('audit', [Admin\AuditController::class, 'index'])->name('audit.index');

        Route::get('tokens', [Admin\TokenController::class, 'index'])->name('tokens.index');
        Route::post('tokens', [Admin\TokenController::class, 'store'])->name('tokens.store');
        Route::delete('tokens/{token}', [Admin\TokenController::class, 'destroy'])->name('tokens.destroy');
    });
});

/*
| Публичная страница опроса по короткой ссылке (вариант 4: 9 строчных согласных латиницы).
| Регистрируется последней, чтобы не перехватывать остальные маршруты.
*/
$code = config('polls.code_regex');

// Лимит 10 отправок в минуту с одного IP проверяется раньше остальной логики -> 429.
Route::get('{code}', [SurveyController::class, 'show'])
    ->where('code', $code)->middleware('survey')->name('survey.show');
Route::post('{code}', [SurveyController::class, 'submit'])
    ->where('code', $code)->middleware(['throttle:survey-submit', 'survey'])->name('survey.submit');
