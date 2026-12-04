<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TokenRequest;
use App\Models\ApiToken;

class TokenController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', ApiToken::class);

        return view('admin.tokens.index', ['tokens' => ApiToken::orderByDesc('id')->get()]);
    }

    public function store(TokenRequest $request)
    {
        [, $plain] = ApiToken::issue($request->user(), $request->validated('name'));

        // Токен показывается один раз (flash), в БД остаётся только хеш.
        return redirect()->route('admin.tokens.index')
            ->with('success', 'Токен создан. Скопируйте его сейчас — повторно он показан не будет.')
            ->with('new_token', $plain);
    }

    public function destroy(ApiToken $token)
    {
        $this->authorize('delete', $token);
        $token->update(['revoked_at' => now()]);

        return back()->with('success', 'Токен отозван.');
    }
}
