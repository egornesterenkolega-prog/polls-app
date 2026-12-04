@extends('layouts.app')
@section('title', 'Удалённые опросы')
@section('content')
<h1>Удалённые опросы</h1>
<p class="muted">Восстановление невозможно; ответы и статистика доступны только для просмотра.</p>
<div class="card">
    <table>
        <tr><th>Заголовок</th><th>Категория</th><th>Ответов</th><th>Удалён</th><th></th></tr>
        @forelse ($polls as $p)
            <tr>
                <td>{{ $p->title }}</td><td>{{ $p->category->title }}</td><td>{{ $p->responses_count }}</td>
                <td>{{ \App\Support\Tz::format($p->deleted_at) }}</td>
                <td class="actions">
                    <a class="btn btn-sm" href="{{ route('admin.polls.responses.index', $p) }}">Ответы</a>
                    <a class="btn btn-sm" href="{{ route('admin.polls.stats', $p) }}">Статистика</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">Удалённых опросов нет.</td></tr>
        @endforelse
    </table>
    @include('partials.pager', ['paginator' => $polls])
</div>
@endsection
