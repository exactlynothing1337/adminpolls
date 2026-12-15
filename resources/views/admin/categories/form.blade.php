@extends('layouts.admin')
@section('title', 'Категория')
@section('content')
<h1>{{ $category->exists ? 'Изменить категорию' : 'Новая категория' }}</h1>
<form class="card" method="post" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
    @csrf @if ($category->exists) @method('put') @endif
    <div class="field"><label for="title">Заголовок</label>
        <input type="text" id="title" name="title" maxlength="255" value="{{ old('title', $category->title) }}">
        @error('title')<p class="err">{{ $message }}</p>@enderror
    </div>
    <button class="btn">Сохранить</button>
</form>
@endsection
