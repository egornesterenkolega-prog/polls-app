@extends('layouts.app')
@section('title', 'Опросы')
@section('content')
<h1>Опросы</h1>
<div class="card">
    <form method="GET" action="{{ route('admin.polls.index') }}" class="row">
        <div><label>Поиск по заголовку</label><input type="text" name="q" value="{{ $filters['q'] ?? '' }}"></div>
        <div><label>Категория</label>
            <select name="category_id"><option value="">Все</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(($filters['category_id'] ?? '') == $c->id)>{{ $c->title }}</option>@endforeach
            </select></div>
        <div><label>Статус</label>
            <select name="status"><option value="">Все</option>
                @foreach (\App\Models\Poll::STATUSES as $k => $v)<option value="{{ $k }}" @selected(($filters['status'] ?? '') === $k)>{{ $v }}</option>@endforeach
            </select></div>
        <div><label>Сортировка</label>
            <select name="sort">
                <option value="created_at" @selected($sort === 'created_at')>По дате создания</option>
                <option value="responses_count" @selected($sort === 'responses_count')>По количеству ответов</option>
            </select></div>
        <div><label>Порядок</label>
            <select name="dir"><option value="desc" @selected($dir === 'desc')>По убыванию</option><option value="asc" @selected($dir === 'asc')>По возрастанию</option></select></div>
        <div style="flex:0"><button class="btn-primary" type="submit">Применить</button></div>
    </form>
</div>
@can('create', \App\Models\Poll::class)<p><a class="btn btn-primary" href="{{ route('admin.polls.create') }}">Создать опрос</a></p>@endcan
<div class="card">
    <table>
        <tr><th>Заголовок</th><th>Категория</th><th>Статус</th><th>Ответов</th><th>Создан</th><th></th></tr>
        @forelse ($polls as $p)
            <tr>
                <td>{{ $p->title }}</td>
                <td>{{ $p->category->title }}</td>
                <td><span class="badge badge-{{ $p->status }}">{{ $p->statusLabel() }}</span></td>
                <td>{{ $p->responses_count }}</td>
                <td>{{ \App\Support\Tz::format($p->created_at) }}</td>
                <td class="actions">
                    <a class="btn btn-sm" href="{{ route('admin.polls.links.index', $p) }}">Ссылки</a>
                    <a class="btn btn-sm" href="{{ route('admin.polls.responses.index', $p) }}">Ответы</a>
                    <a class="btn btn-sm" href="{{ route('admin.polls.stats', $p) }}">Статистика</a>
                    @can('update', $p)<a class="btn btn-sm" href="{{ route('admin.polls.edit', $p) }}">Изменить</a>@endcan
                    @can('create', \App\Models\Poll::class)
                    <form method="POST" action="{{ route('admin.polls.copy', $p) }}">@csrf<button class="btn-sm" type="submit">Копировать</button></form>
                    @endcan
                    @can('delete', $p)
                    <form method="POST" action="{{ route('admin.polls.destroy', $p) }}" onsubmit="return confirm('Удалить опрос?')">@csrf @method('DELETE')<button class="btn-sm btn-danger" type="submit">Удалить</button></form>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">Ничего не найдено.</td></tr>
        @endforelse
    </table>
    @include('partials.pager', ['paginator' => $polls])
</div>
@endsection
