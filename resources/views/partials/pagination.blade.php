@if ($paginator->hasPages())
<nav class="pages">
    @if ($paginator->previousPageUrl())<a href="{{ $paginator->previousPageUrl() }}">Назад</a>@endif
    <span>Страница {{ $paginator->currentPage() }} из {{ $paginator->lastPage() }}</span>
    @if ($paginator->nextPageUrl())<a href="{{ $paginator->nextPageUrl() }}">Вперёд</a>@endif
</nav>
@endif
