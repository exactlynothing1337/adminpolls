<h1>{{ $poll->title }} @if ($poll->trashed())<span class="badge">удалён, только просмотр</span>@endif</h1>
<nav class="tabs">
    <a href="{{ route('admin.polls.show', $poll) }}" @class(['on' => request()->routeIs('admin.polls.show')])>Просмотр</a>
    @can('update', $poll)
        <a href="{{ route('admin.polls.edit', $poll) }}" @class(['on' => request()->routeIs('admin.polls.edit')])>Редактирование</a>
        <a href="{{ route('admin.links.index', $poll) }}" @class(['on' => request()->routeIs('admin.links.*')])>Короткие ссылки</a>
    @endcan
    <a href="{{ route('admin.responses.index', $poll) }}" @class(['on' => request()->routeIs('admin.responses.*')])>Ответы</a>
    <a href="{{ route('admin.stats', $poll) }}" @class(['on' => request()->routeIs('admin.stats')])>Статистика</a>
</nav>
