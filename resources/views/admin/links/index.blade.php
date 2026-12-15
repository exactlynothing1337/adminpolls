@extends('layouts.admin')
@section('title', 'Короткие ссылки')
@section('content')
@include('partials.tabs')
@if (session('created_link'))<div class="flash">Ссылка создана: <a href="{{ session('created_link') }}">{{ session('created_link') }}</a></div>@endif
<form class="card row" method="post" action="{{ route('admin.links.store', $poll) }}">
    @csrf
    <div class="field"><label>Название</label><input type="text" name="title" maxlength="64" value="{{ old('title') }}">@error('title')<p class="err">{{ $message }}</p>@enderror</div>
    <div class="field"><label>Лимит прохождений</label><input type="number" name="max_completions" min="1" value="{{ old('max_completions') }}">@error('max_completions')<p class="err">{{ $message }}</p>@enderror</div>
    <div class="field"><label>Действует до</label><input type="datetime-local" name="expires_at" value="{{ old('expires_at') }}">@error('expires_at')<p class="err">{{ $message }}</p>@enderror</div>
    <button class="btn">Создать ссылку</button>
</form>
<div class="scroll"><table>
    <tr><th>URL</th><th>Название</th><th>Переходы</th><th>Прохождения</th><th>Конверсия</th><th>Остаток</th><th>Статус</th><th></th></tr>
    @forelse ($links as $link)
        <tr>
            <td><a href="{{ $link->url() }}">{{ $link->url() }}</a></td>
            <td>{{ $link->title }}</td>
            <td>{{ $link->visits_count }}</td>
            <td>{{ $link->responses_count }}</td>
            <td>{{ $link->visits_count ? number_format($link->responses_count * 100 / $link->visits_count, 1, ',', '').' %' : '—' }}</td>
            <td>{{ $link->max_completions === null ? '—' : max(0, $link->max_completions - $link->responses_count) }}</td>
            <td><span class="badge">{{ $link->statusLabel() }}</span></td>
            <td>
                <form class="inline" method="post" action="{{ route('admin.links.toggle', [$poll, $link]) }}">@csrf @method('patch')<button class="btn alt">{{ $link->is_active ? 'Деактивировать' : 'Активировать' }}</button></form>
                <form class="inline" method="post" action="{{ route('admin.links.destroy', [$poll, $link]) }}" onsubmit="return confirm('Удалить ссылку безвозвратно?')">@csrf @method('delete')<button class="btn danger">Удалить</button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="8">Ссылок нет. Создайте первую, чтобы опрос можно было пройти.</td></tr>
    @endforelse
</table></div>
@endsection
