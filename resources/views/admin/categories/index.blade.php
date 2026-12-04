@extends('layouts.app')
@section('title', 'Категории')
@section('content')
<h1>Категории</h1>
@can('create', \App\Models\Category::class)
<div class="card">
    <form method="POST" action="{{ route('admin.categories.store') }}" class="row">
        @csrf
        <div>
            <label for="title">Новая категория</label>
            <input type="text" id="title" name="title" value="{{ old('title') }}">
            @error('title')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div style="flex:0"><button class="btn-primary" type="submit">Создать</button></div>
    </form>
</div>
@endcan
<div class="card">
    <table>
        <tr><th>Заголовок</th><th>Опросов</th><th></th></tr>
        @forelse ($categories as $c)
            <tr>
                <td>{{ $c->title }}</td>
                <td>{{ $c->polls_count }}</td>
                <td class="actions">
                    @can('update', $c)<a class="btn btn-sm" href="{{ route('admin.categories.edit', $c) }}">Изменить</a>@endcan
                    @can('delete', $c)
                    <form method="POST" action="{{ route('admin.categories.destroy', $c) }}" onsubmit="return confirm('Удалить категорию?')">
                        @csrf @method('DELETE')<button class="btn-sm btn-danger" type="submit">Удалить</button>
                    </form>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="3" class="muted">Категорий пока нет.</td></tr>
        @endforelse
    </table>
</div>
@endsection
