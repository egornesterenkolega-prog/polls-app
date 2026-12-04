@extends('layouts.app')
@section('title', 'Редактирование категории')
@section('content')
<h1>Редактирование категории</h1>
<div class="card">
    <form method="POST" action="{{ route('admin.categories.update', $category) }}">
        @csrf @method('PUT')
        <label for="title">Заголовок</label>
        <input type="text" id="title" name="title" value="{{ old('title', $category->title) }}">
        @error('title')<div class="err">{{ $message }}</div>@enderror
        <p><button class="btn-primary" type="submit">Сохранить</button> <a class="btn" href="{{ route('admin.categories.index') }}">Назад</a></p>
    </form>
</div>
@endsection
