@extends('layouts.app')
@section('title', 'Ответы')
@section('content')
<h1>Ответы: {{ $poll->title }}</h1>
@if ($poll->trashed())<div class="alert alert-err">Опрос удалён — только просмотр.</div>@endif
<div class="card">
    <form method="GET" class="row">
        <div><label>Короткая ссылка</label>
            <select name="link_id"><option value="">Все</option>
                @foreach ($links as $l)<option value="{{ $l->id }}" @selected(($filters['link_id'] ?? null) == $l->id)>{{ $l->name }} ({{ $l->code }})</option>@endforeach
            </select></div>
        <div><label>С</label><input type="date" name="from" value="{{ $filters['from'] }}"></div>
        <div><label>По</label><input type="date" name="to" value="{{ $filters['to'] }}"></div>
        <div><label class="check"><input type="checkbox" name="suspicious" value="1" @checked($filters['suspicious'])> Только подозрительные</label></div>
        <div style="flex:0"><button class="btn-primary" type="submit">Применить</button></div>
    </form>
    <p style="margin-bottom:0"><a class="btn btn-sm" href="{{ route('admin.polls.responses.export', array_merge(['poll' => $poll], array_filter($filters))) }}">Экспорт CSV</a>
       <a class="btn btn-sm" href="{{ route('admin.polls.stats', $poll) }}">Статистика</a></p>
</div>
<div class="card">
    <table>
        <tr><th>Дата ({{ config('polls.timezone') }})</th><th>Ссылка</th><th>IP</th><th>User-Agent</th><th>Длительность</th><th></th></tr>
        @forelse ($responses as $r)
            <tr>
                <td>{{ \App\Support\Tz::format($r->submitted_at, 'd.m.Y H:i:s') }}</td>
                <td>{{ $r->link_name }} <span class="muted">{{ $r->link_code }}</span>
                    @if (! $r->shortLink || $r->shortLink->trashed())<span class="badge badge-closed">ссылка удалена</span>@endif</td>
                <td>{{ $r->ip }}</td>
                <td class="muted">{{ $r->user_agent }}</td>
                <td>{{ sprintf('%02d:%02d', intdiv($r->duration_seconds, 60), $r->duration_seconds % 60) }}
                    @if ($r->is_suspicious)<span class="badge badge-draft">подозрительное</span>@endif
                    @if ($r->is_excluded)<span class="badge badge-closed">исключено</span>@endif</td>
                <td><a class="btn btn-sm" href="{{ route('admin.polls.responses.show', [$poll, $r]) }}">Открыть</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">Ответов нет.</td></tr>
        @endforelse
    </table>
    @include('partials.pager', ['paginator' => $responses])
</div>
@endsection
