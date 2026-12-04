<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Админ-панель') — Опросы</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="top">
    <a class="brand" href="{{ route('admin.polls.index') }}">Опросы</a>
    @auth
        <a href="{{ route('admin.polls.index') }}">Опросы</a>
        <a href="{{ route('admin.polls.trashed') }}">Удалённые</a>
        <a href="{{ route('admin.categories.index') }}">Категории</a>
        <a href="{{ route('admin.audit.index') }}">Журнал</a>
        @can('viewAny', \App\Models\ApiToken::class)
            <a href="{{ route('admin.tokens.index') }}">API-токены</a>
        @endcan
        <span class="spacer"></span>
        <span class="muted" style="color:#94a3b8">{{ auth()->user()->name }} ({{ auth()->user()->role === 'admin' ? 'администратор' : 'аналитик' }})</span>
        <form method="POST" action="{{ route('admin.logout') }}">@csrf <button class="btn-sm" type="submit">Выйти</button></form>
    @endauth
</header>
<main>
    @if (session('success'))<div class="alert alert-ok">{{ session('success') }}</div>@endif
    @if (session('error'))<div class="alert alert-err">{{ session('error') }}</div>@endif
    @if ($errors->has('status'))<div class="alert alert-err">{{ $errors->first('status') }}</div>@endif
    @yield('content')
</main>
</body>
</html>
