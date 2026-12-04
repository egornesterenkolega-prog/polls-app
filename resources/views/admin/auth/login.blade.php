@extends('layouts.app')
@section('title', 'Вход')
@section('content')
<div class="card narrow">
    <h1>Вход в админ-панель</h1>
    <form method="POST" action="{{ route('admin.login.submit') }}">
        @csrf
        <label for="login">Логин</label>
        <input type="text" id="login" name="login" value="{{ old('login') }}" autofocus>
        <label for="password">Пароль</label>
        <input type="password" id="password" name="password">
        @error('login')<div class="err">{{ $message }}</div>@enderror
        @error('password')<div class="err">{{ $message }}</div>@enderror
        <p><button class="btn-primary" type="submit">Войти</button></p>
    </form>
</div>
@endsection
