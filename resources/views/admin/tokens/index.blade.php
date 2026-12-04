@extends('layouts.app')
@section('title', 'API-токены')
@section('content')
<h1>API-токены</h1>
@if (session('new_token'))
    <div class="alert alert-ok">Новый токен (показывается один раз): <code>{{ session('new_token') }}</code></div>
@endif
<div class="card">
    <form method="POST" action="{{ route('admin.tokens.store') }}" class="row">
        @csrf
        <div><label>Название токена</label><input type="text" name="name" value="{{ old('name') }}">
            @error('name')<div class="err">{{ $message }}</div>@enderror</div>
        <div style="flex:0"><button class="btn-primary" type="submit">Создать</button></div>
    </form>
</div>
<div class="card">
    <table>
        <tr><th>Название</th><th>Создан</th><th>Последнее использование</th><th>Статус</th><th></th></tr>
        @forelse ($tokens as $t)
            <tr>
                <td>{{ $t->name }}</td>
                <td>{{ \App\Support\Tz::format($t->created_at) }}</td>
                <td>{{ $t->last_used_at ? \App\Support\Tz::format($t->last_used_at) : '—' }}</td>
                <td>{{ $t->isRevoked() ? 'отозван' : 'активен' }}</td>
                <td>@unless ($t->isRevoked())
                    <form method="POST" action="{{ route('admin.tokens.destroy', $t) }}">@csrf @method('DELETE')<button class="btn-sm btn-danger" type="submit">Отозвать</button></form>
                @endunless</td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">Токенов нет.</td></tr>
        @endforelse
    </table>
</div>
@endsection
