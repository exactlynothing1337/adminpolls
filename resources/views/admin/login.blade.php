@extends('layouts.admin')
@section('title', 'Вход')
@section('content')
<form method="post" action="/admin/login" class="card login">
    @csrf
    <p class="brand">Admin Polls</p>
    <h1>Вход в админ-панель</h1>
    @error('login')<p class="err">{{ $message }}</p>@enderror
    <div class="field"><label for="login">Логин</label><input type="text" id="login" name="login" value="{{ old('login') }}" required autofocus></div>
    <div class="field"><label for="password">Пароль</label><input type="password" id="password" name="password" required>
        @error('password')<p class="err">{{ $message }}</p>@enderror</div>
    <button class="btn" style="width:100%">Войти</button>
</form>
@endsection
