@extends('layouts.app')
@section('title', 'Статистика')
@section('content')
<h1>Статистика: {{ $poll->title }}</h1>
<div class="card">
    <form method="GET" class="row">
        <div><label>Короткая ссылка</label>
            <select name="link_id"><option value="">Все</option>
                @foreach ($links as $l)<option value="{{ $l->id }}" @selected(($filters['link_id'] ?? null) == $l->id)>{{ $l->name }} ({{ $l->code }})</option>@endforeach
            </select></div>
        <div><label>С</label><input type="date" name="from" value="{{ $filters['from'] }}"></div>
        <div><label>По</label><input type="date" name="to" value="{{ $filters['to'] }}"></div>
        <div style="flex:0"><button class="btn-primary" type="submit">Применить</button></div>
    </form>
    <p class="muted" style="margin-bottom:0">Прохождений (без исключённых): <strong>{{ $stats['poll']['responses_count'] }}</strong></p>
</div>
@foreach ($stats['questions'] as $q)
    <div class="card">
        <h3>{{ $loop->iteration }}. {{ $q['text'] }}</h3>
        <p class="muted">{{ \App\Models\Question::TYPES[$q['type']] }} — ответили {{ $q['answered'] }}
            @unless ($q['is_required'])· пропусков: {{ $q['skipped'] }}@endunless</p>
        @if (isset($q['options']))
            @foreach ($q['options'] as $o)
                <div>{{ $o['text'] }} — {{ \App\Support\Plural::answers($o['count']) }} ({{ $o['percent'] }} %)</div>
                <div class="bar" style="margin-bottom:6px"><span style="width:{{ $o['percent'] }}%"></span></div>
            @endforeach
            @if ($q['type'] === 'multiple')<p class="muted">Проценты считаются от числа респондентов, ответивших на вопрос; сумма может превышать 100 %.</p>@endif
        @elseif ($q['type'] === 'scale')
            <p>Среднее: {{ $q['average'] === null ? '—' : number_format($q['average'], 2, ',', '') }} · Медиана: {{ $q['median'] === null ? '—' : $q['median'] }}</p>
            @foreach ($q['distribution'] as $value => $count)
                <div>{{ $value }} — {{ \App\Support\Plural::answers($count) }}</div>
            @endforeach
        @else
            <p>Последние ответы ({{ \App\Support\Plural::answers($q['answered']) }} всего):</p>
            <ul>@forelse ($q['latest'] as $t)<li>{{ $t }}</li>@empty<li class="muted">Нет ответов</li>@endforelse</ul>
        @endif
    </div>
@endforeach
@endsection
