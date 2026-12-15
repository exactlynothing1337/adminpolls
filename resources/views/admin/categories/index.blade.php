@extends('layouts.admin')
@section('title', 'Категории')
@section('content')
<h1>Категории</h1>
<p><a class="btn" href="{{ route('admin.categories.create') }}">Создать категорию</a></p>
<div class="scroll"><table>
    <tr><th>Заголовок</th><th>Опросов</th><th></th></tr>
    @forelse ($categories as $category)
        <tr>
            <td>{{ $category->title }}</td>
            <td>{{ $category->polls_count }}</td>
            <td>
                <a href="{{ route('admin.categories.edit', $category) }}">Изменить</a>
                <form class="inline" method="post" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Удалить категорию?')">
                    @csrf @method('delete')<button class="btn danger">Удалить</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="3">Категорий пока нет — создайте первую.</td></tr>
    @endforelse
</table></div>
@endsection
