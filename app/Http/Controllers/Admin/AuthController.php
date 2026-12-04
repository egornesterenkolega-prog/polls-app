<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return Auth::check() ? redirect()->route('admin.polls.index') : view('admin.auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        // Блокировка перебора: 5 неудач для пары «логин + IP» -> 60 секунд.
        $key = 'login:'.Str::lower($request->input('login')).'|'.$request->ip();
        $max = config('polls.login_max_attempts');

        if (RateLimiter::tooManyAttempts($key, $max)) {
            $seconds = RateLimiter::availableIn($key);

            return back()->withInput($request->only('login'))
                ->withErrors(['login' => "Слишком много попыток входа. Повторите через $seconds с."]);
        }

        if (! Auth::attempt($request->only('login', 'password'))) {
            RateLimiter::hit($key, config('polls.login_lock_seconds'));

            return back()->withInput($request->only('login'))
                ->withErrors(['login' => 'Неверный логин или пароль.']);
        }

        RateLimiter::clear($key); // успешный вход сбрасывает счётчик
        $request->session()->regenerate(); // новый идентификатор сессии

        return redirect()->intended(route('admin.polls.index'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
