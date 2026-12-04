@extends('layouts.app')
@section('title', 'Прохождение')
@section('content')
@php $answers = $response->answers->keyBy('question_id'); @endphp
<h1>Прохождение №{{ $response->id }}</h1>
<div class="card">
    <table>
        <tr><th style="width:200px">User-Agent</th><td>{{ $response->user_agent }}</td></tr>
        <tr><th>Короткая ссылка</th><td>{{ $response->link_name }} ({{ $response->link_code }})
            @if (! $response->shortLink || $response->shortLink->trashed())<span class="badge badge-closed">ссылка удалена</span>@endif</td></tr>
        <tr><th>IP</th><td>{{ $response->ip }}</td></tr>
        <tr><th>Дата ({{ config('polls.timezone') }})</th><td>{{ \App\Support\Tz::format($response->submitted_at, 'd.m.Y H:i:s') }}</td></tr>
        <tr><th>Длительность</th><td>{{ sprintf('%02d:%02d', intdiv($response->duration_seconds, 60), $response->duration_seconds % 60) }}
            @if ($response->is_suspicious)<span class="badge badge-draft">подозрительное</span>@endif</td></tr>
    </table>
    @can('update', $response)
    <form method="POST" action="{{ route('admin.polls.responses.exclusion', [$poll, $response]) }}" style="margin-top:12px">
        @csrf<button type="submit">{{ $response->is_excluded ? 'Снять отметку «исключено»' : 'Исключить из статистики' }}</button>
    </form>
    @endcan
</div>
<div class="card">
    <h2>Ответы (тексты — на момент прохождения)</h2>
    @foreach ($response->snapshot['questions'] as $q)
        @php $a = $answers->get($q['id']); $selected = $a ? $a->selectedOptions->pluck('option_id')->all() : []; @endphp
        <div class="question">
            <strong>{{ $q['text'] }}</strong>@if ($q['is_required']) <span class="req">*</span>@endif
            <div>
                @if (! $a)<span class="muted">— нет ответа —</span>
                @elseif ($q['type'] === 'scale')Оценка: {{ $a->value_number }} из {{ $q['scale_max'] }}
                @elseif ($q['type'] === 'text'){{ $a->value_text }}
                @else
                    {{-- Показан порядок вариантов, который видел пользователь --}}
                    @foreach ($q['options'] as $o)
                        <div>{{ in_array($o['id'], $selected) ? '☑' : '☐' }} {{ $o['text'] }}</div>
                    @endforeach
                @endif
            </div>
        </div>
    @endforeach
    <a class="btn" href="{{ route('admin.polls.responses.index', $poll) }}">К списку</a>
</div>
@endsection
