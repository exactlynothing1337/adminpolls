@extends('layouts.admin')
@section('title', 'Ответы')
@section('content')
@include('partials.tabs')
<form class="card row" method="get">
    <div class="field"><label>Ссылка</label><select name="link"><option value="">Все</option>
        @foreach ($links as $l)<option value="{{ $l->id }}" @selected(($filters['link'] ?? null) == $l->id)>{{ $l->title }} ({{ $l->code }}){{ $l->trashed() ? ', удалена' : '' }}</option>@endforeach
    </select></div>
    <div class="field"><label>С</label><input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></div>
    <div class="field"><label>По</label><input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></div>
    <label><input type="checkbox" name="suspicious" value="1" @checked($filters['suspicious'] ?? false)> Только подозрительные</label>
    <button class="btn">Показать</button>
    <a class="btn alt" href="{{ route('admin.responses.export', ['poll' => $poll->id] + $filters) }}">Экспорт CSV</a>
</form>
<p>Найдено: {{ $responses->total() }}</p>
@forelse ($responses as $response)
    <div class="card">
        <h2>Прохождение №{{ $response->id }}
            @if ($response->is_suspicious)<span class="badge">подозрительное</span>@endif
            @if ($response->is_excluded)<span class="badge">исключённое</span>@endif</h2>
        <p class="muted pre">{{ \App\Support\Format::date($response->submitted_at, 'd.m.Y H:i:s') }}, длительность {{ \App\Support\Format::duration($response->duration_seconds) }}
IP: {{ $response->ip }}
User-Agent: {{ $response->user_agent }}
Ссылка: {{ $response->link->title }} ({{ $response->link->code }}){{ $response->link->trashed() ? ' — удалена' : '' }}</p>
        <dl>
            @foreach ($poll->questions as $question)
                @if ($answer = $response->answers->firstWhere('question_id', $question->id))
                    <dt><strong>{{ $answer->question_text }}</strong></dt>
                    <dd class="pre">{{ $answer->is_answered ? $answer->display() : 'пропущен' }}</dd>
                @endif
            @endforeach
        </dl>
        @can('update', $poll)
            <form method="post" action="{{ route('admin.responses.exclude', [$poll, $response]) }}">@csrf @method('patch')<button class="btn alt">{{ $response->is_excluded ? 'Вернуть в статистику' : 'Исключить' }}</button></form>
        @endcan
    </div>
@empty
    <div class="card">Ответов нет.</div>
@endforelse
{{ $responses->links() }}
@endsection
