@extends('layouts.admin')
@section('title', 'Опросы')
@section('content')
<h1>Опросы</h1>
<p>
    @can('create', \App\Models\Poll::class)<a class="btn" href="{{ route('admin.polls.create') }}">Создать опрос</a>@endcan
    <a class="btn alt" href="{{ route('admin.polls.trash') }}">Удалённые</a>
</p>
<form class="card row" method="get">
    <div class="field"><label>Поиск по заголовку</label><input type="text" name="q" value="{{ $filters['q'] }}"></div>
    <div class="field"><label>Категория</label><select name="category"><option value="">Все</option>
        @foreach ($categories as $c)<option value="{{ $c->id }}" @selected($filters['category'] === $c->id)>{{ $c->title }}</option>@endforeach
    </select></div>
    <div class="field"><label>Статус</label><select name="status"><option value="">Все</option>
        @foreach (\App\Models\Poll::STATUSES as $v => $label)<option value="{{ $v }}" @selected($filters['status'] === $v)>{{ $label }}</option>@endforeach
    </select></div>
    <div class="field"><label>Сортировка</label><select name="sort">
        <option value="created_at">По дате создания</option>
        <option value="responses" @selected($filters['sort'] === 'responses_count')>По количеству ответов</option>
    </select></div>
    <div class="field"><label>Порядок</label><select name="dir">
        <option value="desc">По убыванию</option><option value="asc" @selected($filters['dir'] === 'asc')>По возрастанию</option>
    </select></div>
    <button class="btn">Показать</button>
</form>
<div class="scroll"><table>
    <tr><th>Заголовок</th><th>Категория</th><th>Статус</th><th>Ответов</th><th>Создан</th><th>Действия</th></tr>
    @forelse ($polls as $poll)
        <tr>
            <td><a href="{{ route('admin.polls.show', $poll) }}">{{ $poll->title }}</a></td>
            <td>{{ $poll->category->title }}</td>
            <td><span class="badge">{{ \App\Models\Poll::STATUSES[$poll->status] }}</span></td>
            <td>{{ $poll->responses_count }}</td>
            <td>{{ \App\Support\Format::date($poll->created_at) }}</td>
            <td>
                <a href="{{ route('admin.stats', $poll) }}">Статистика</a>
                @can('update', $poll)
                    <a href="{{ route('admin.links.index', $poll) }}">Ссылки</a>
                    <a href="{{ route('admin.polls.edit', $poll) }}">Изменить</a>
                    <form class="inline" method="post" action="{{ route('admin.polls.copy', $poll) }}">@csrf<button class="btn alt">Копировать</button></form>
                    <form class="inline" method="post" action="{{ route('admin.polls.destroy', $poll) }}" onsubmit="return confirm('Удалить опрос? Восстановить его будет нельзя.')">@csrf @method('delete')<button class="btn danger">Удалить</button></form>
                @endcan
            </td>
        </tr>
    @empty
        <tr><td colspan="6">Ничего не найдено. Измените фильтры.</td></tr>
    @endforelse
</table></div>
{{ $polls->links() }}
@endsection
