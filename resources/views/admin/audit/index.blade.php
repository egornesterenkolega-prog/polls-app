@extends('layouts.app')
@section('title', 'Журнал действий')
@section('content')
<h1>Журнал действий</h1>
<div class="card">
    <form method="GET" class="row">
        <div><label>Пользователь</label>
            <select name="user_id"><option value="">Все</option>
                @foreach ($users as $u)<option value="{{ $u->id }}" @selected(($filters['user_id'] ?? '') == $u->id)>{{ $u->login }}</option>@endforeach
            </select></div>
        <div><label>Сущность</label>
            <select name="entity_type"><option value="">Все</option>
                @foreach ($entities as $e)<option value="{{ $e }}" @selected(($filters['entity_type'] ?? '') === $e)>{{ $e }}</option>@endforeach
            </select></div>
        <div><label>С</label><input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></div>
        <div><label>По</label><input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></div>
        <div style="flex:0"><button class="btn-primary" type="submit">Применить</button></div>
    </form>
</div>
<div class="card">
    <table>
        <tr><th>Дата ({{ config('polls.timezone') }})</th><th>Пользователь</th><th>IP</th><th>Действие</th><th>Сущность</th><th>Было</th><th>Стало</th></tr>
        @forelse ($logs as $l)
            <tr>
                <td>{{ \App\Support\Tz::format($l->created_at, 'd.m.Y H:i:s') }}</td>
                <td>{{ $l->user_login }}</td><td>{{ $l->ip }}</td><td>{{ $l->action }}</td>
                <td>{{ $l->entity_type }} #{{ $l->entity_id }}</td>
                <td><pre class="json">{{ $l->old_values ? json_encode($l->old_values, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : '' }}</pre></td>
                <td><pre class="json">{{ $l->new_values ? json_encode($l->new_values, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) : '' }}</pre></td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">Записей нет.</td></tr>
        @endforelse
    </table>
    @include('partials.pager', ['paginator' => $logs])
</div>
@endsection
