@extends('layouts.app')
@section('title', 'Короткие ссылки')
@section('content')
<h1>Короткие ссылки: {{ $poll->title }}</h1>
@if (session('created_link'))
    <div class="alert alert-ok">Ссылка создана: <a href="{{ session('created_link') }}" target="_blank">{{ session('created_link') }}</a></div>
@endif
@can('create', \App\Models\ShortLink::class)
<div class="card">
    <h2>Новая ссылка</h2>
    <form method="POST" action="{{ route('admin.polls.links.store', $poll) }}" class="row">
        @csrf
        <div><label>Название</label><input type="text" name="name" value="{{ old('name') }}" placeholder="Рассылка в Telegram">
            @error('name')<div class="err">{{ $message }}</div>@enderror</div>
        <div><label>Лимит прохождений</label><input type="number" name="max_uses" min="1" value="{{ old('max_uses') }}">
            @error('max_uses')<div class="err">{{ $message }}</div>@enderror</div>
        <div><label>Действует до ({{ config('polls.timezone') }})</label><input type="datetime-local" name="expires_at" value="{{ old('expires_at') }}">
            @error('expires_at')<div class="err">{{ $message }}</div>@enderror</div>
        <div style="flex:0"><button class="btn-primary" type="submit">Создать</button></div>
    </form>
</div>
@endcan
<div class="card">
    <table>
        <tr><th>Ссылка</th><th>Название</th><th>Переходов</th><th>Завершено</th><th>Конверсия</th><th>Остаток</th><th>Статус</th><th></th></tr>
        @forelse ($links as $l)
            @php
                $status = $l->statusKey($now);
                $conv = $l->opens_count > 0 ? number_format($l->responses_count / $l->opens_count * 100, 1, ',', '') . ' %' : '—';
            @endphp
            <tr>
                <td><a href="{{ $l->url() }}" target="_blank">{{ $l->url() }}</a></td>
                <td>{{ $l->name }}</td>
                <td>{{ $l->opens_count }}</td>
                <td>{{ $l->responses_count }}</td>
                <td>{{ $conv }}</td>
                <td>{{ $l->max_uses === null ? '∞' : max(0, $l->max_uses - $l->responses_count) }}</td>
                <td><span class="badge badge-{{ $status }}">{{ \App\Models\ShortLink::STATUS_LABELS[$status] }}</span></td>
                <td class="actions">
                    @can('update', $l)
                    <form method="POST" action="{{ route('admin.polls.links.toggle', [$poll, $l]) }}">@csrf<button class="btn-sm" type="submit">{{ $l->is_active ? 'Деактивировать' : 'Активировать' }}</button></form>
                    @endcan
                    @can('delete', $l)
                    <form method="POST" action="{{ route('admin.polls.links.destroy', [$poll, $l]) }}" onsubmit="return confirm('Удалить ссылку?')">@csrf @method('DELETE')<button class="btn-sm btn-danger" type="submit">Удалить</button></form>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">Ссылок пока нет.</td></tr>
        @endforelse
    </table>
</div>
@endsection
