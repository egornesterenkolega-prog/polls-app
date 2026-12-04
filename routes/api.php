<?php

use App\Http\Controllers\Api\StatsController;
use Illuminate\Support\Facades\Route;

// GET /api/polls/{id}/stats - Bearer-токен, не более 60 запросов в минуту на токен.
Route::middleware(['api.token', 'throttle:api-stats'])->group(function () {
    Route::get('polls/{poll}/stats', [StatsController::class, 'show']);
});
