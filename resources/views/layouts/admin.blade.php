<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — Admin Polls</title>
    <link rel="stylesheet" href="/app.css">
</head>
<body>
@auth
<header class="top">
    <strong>Admin Polls</strong>
    <a href="{{ route('admin.polls.index') }}" @class(['on' => request()->routeIs('admin.polls.*', 'admin.links.*', 'admin.responses.*', 'admin.stats')])>Опросы</a>
    @can('manage')
        <a href="{{ route('admin.categories.index') }}" @class(['on' => request()->routeIs('admin.categories.*')])>Категории</a>
        <a href="{{ route('admin.tokens.index') }}" @class(['on' => request()->routeIs('admin.tokens.*')])>API-токены</a>
    @endcan
    <a href="{{ route('admin.audit') }}" @class(['on' => request()->routeIs('admin.audit')])>Журнал</a>
    <form method="post" action="{{ route('admin.logout') }}">
        @csrf
        <span>{{ auth()->user()->login }}</span>
        <button class="btn">Выйти</button>
    </form>
</header>
@endauth
<main>
    @if (session('success'))<div class="flash">{{ session('success') }}</div>@endif
    @if (session('error'))<div class="flash bad">{{ session('error') }}</div>@endif
    @error('status')<div class="flash bad">{{ $message }}</div>@enderror
    @yield('content')
</main>
</body>
</html>
