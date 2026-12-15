<h1>{{ $poll->title }} @if ($poll->trashed())<span class="badge">удалён, только просмотр</span>@endif</h1>
<p class="row">
    <a href="{{ route('admin.polls.show', $poll) }}">Просмотр</a>
    @can('update', $poll)
        <a href="{{ route('admin.polls.edit', $poll) }}">Редактирование</a>
        <a href="{{ route('admin.links.index', $poll) }}">Короткие ссылки</a>
    @endcan
    <a href="{{ route('admin.responses.index', $poll) }}">Ответы</a>
    <a href="{{ route('admin.stats', $poll) }}">Статистика</a>
</p>
