@extends('layouts.app')
@section('title', $poll ? 'Редактирование опроса' : 'Новый опрос')
@section('content')
@php
    $canEdit = auth()->user()->isAdmin();
    $locked = $mode === 'locked';
    $structure = $mode === 'draft';
@endphp
<h1>{{ $poll ? 'Редактирование опроса' : 'Новый опрос' }}</h1>

@if ($poll)
<div class="card">
    <span class="badge badge-{{ $poll->status }}">{{ $poll->statusLabel() }}</span>
    @if ($mode === 'free')<span class="muted"> Ответов нет: нельзя добавлять/удалять вопросы и варианты, менять тип и параметры.</span>@endif
    @if ($locked)<span class="muted"> Есть ответы: разрешено менять только заголовок, описание, период и тексты.</span>@endif
    @if ($canEdit)
    <div class="actions" style="margin-top:10px">
        @if ($poll->status === 'draft' || $poll->status === 'closed')
        <form method="POST" action="{{ route('admin.polls.status', $poll) }}">@csrf<input type="hidden" name="status" value="published"><button class="btn-sm" type="submit">Опубликовать</button></form>
        @endif
        @if ($poll->status === 'published')
        <form method="POST" action="{{ route('admin.polls.status', $poll) }}">@csrf<input type="hidden" name="status" value="closed"><button class="btn-sm" type="submit">Закрыть</button></form>
        @endif
    </div>
    @endif
</div>
@endif

<form method="POST" id="poll-form" action="{{ $poll ? route('admin.polls.update', $poll) : route('admin.polls.store') }}">
    @csrf
    @if ($poll) @method('PUT') @endif

    <div class="card">
        <label for="title">Заголовок</label>
        <input type="text" id="title" name="title" value="{{ old('title', $poll?->title) }}">
        @error('title')<div class="err">{{ $message }}</div>@enderror

        <label for="description">Описание</label>
        <textarea id="description" name="description">{{ old('description', $poll?->description) }}</textarea>
        @error('description')<div class="err">{{ $message }}</div>@enderror

        <div class="row">
            <div>
                <label for="category_id">Категория</label>
                <select id="category_id" name="category_id" @disabled($locked)>
                    <option value="">— выберите —</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}" @selected(old('category_id', $poll?->category_id) == $c->id)>{{ $c->title }}</option>
                    @endforeach
                </select>
                @error('category_id')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="starts_at">Начало ({{ config('polls.timezone') }})</label>
                <input type="datetime-local" id="starts_at" name="starts_at" value="{{ $startsAt }}">
                @error('starts_at')<div class="err">{{ $message }}</div>@enderror
            </div>
            <div>
                <label for="ends_at">Окончание</label>
                <input type="datetime-local" id="ends_at" name="ends_at" value="{{ $endsAt }}">
                @error('ends_at')<div class="err">{{ $message }}</div>@enderror
            </div>
        </div>
        @unless ($locked)
        <label class="check"><input type="hidden" name="shuffle_options" value="0">
            <input type="checkbox" name="shuffle_options" value="1" @checked(old('shuffle_options', $poll?->shuffle_options))> Перемешивать варианты ответа</label>
        @endunless
    </div>

    <div class="card">
        <h2>Вопросы</h2>
        @error('questions')<div class="err">{{ $message }}</div>@enderror
        <div id="questions"></div>
        @if ($structure)<button type="button" id="add-question">+ Добавить вопрос</button>@endif
    </div>

    @if ($canEdit)<button class="btn-primary" type="submit">Сохранить</button>@endif
    <a class="btn" href="{{ route('admin.polls.index') }}">К списку</a>
</form>

<script>
    window.POLL_FORM = {{ \Illuminate\Support\Js::from([
        'mode' => $mode,
        'questions' => $questions,
        'errors' => $errors->messages(),
        'types' => \App\Models\Question::TYPES,
    ]) }};
</script>
<script src="{{ asset('js/poll-form.js') }}"></script>
@endsection
