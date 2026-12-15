@extends('layouts.admin')
@section('title', 'Статистика')
@section('content')
@include('partials.tabs')
<form class="card row" method="get">
    <div class="field"><label>Ссылка</label><select name="link"><option value="">Все</option>
        @foreach ($links as $l)<option value="{{ $l->id }}" @selected(($filters['link'] ?? null) == $l->id)>{{ $l->title }} ({{ $l->code }})</option>@endforeach
    </select></div>
    <div class="field"><label>С</label><input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></div>
    <div class="field"><label>По</label><input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></div>
    <button class="btn">Показать</button>
</form>
<div class="card stat"><b>{{ $stats['total'] }}</b><span>Всего прохождений без исключённых</span></div>
@foreach ($stats['questions'] as $q)
    <div class="card q">
        <h2>{{ $q['text'] }} ({{ \App\Models\Question::TYPES[$q['type']] }}) — ответили {{ $q['answered'] }}</h2>
        @unless ($q['required'])<p class="muted">Пропусков: {{ $q['skipped'] }}</p>@endunless
        @if (isset($q['options']))
            @if ($q['type'] === 'multiple')<p class="muted">Проценты считаются от ответивших на вопрос, их сумма может превышать 100 %.</p>@endif
            @foreach ($q['options'] as $option)
                <div>{{ $option['text'] }} – {{ \App\Support\Format::answers($option['count']) }} ({{ $option['percent'] }} %)
                    <div class="bar"><i style="width:{{ $option['percent'] }}%"></i></div></div>
            @endforeach
        @elseif ($q['type'] === 'scale')
            <p>Среднее: {{ number_format($q['average'], 2, ',', '') }}. Медиана: {{ $q['median'] }}.</p>
            @foreach ($q['distribution'] as $value => $count)
                <div>{{ $value }} – {{ \App\Support\Format::answers($count) }}
                    <div class="bar"><i style="width:{{ $q['answered'] ? round($count * 100 / $q['answered']) : 0 }}%"></i></div></div>
            @endforeach
        @else
            <p>Последние ответы:</p>
            <ul>@forelse ($q['latest'] as $text)<li class="pre">{{ $text }}</li>@empty<li>пока нет</li>@endforelse</ul>
        @endif
    </div>
@endforeach
@endsection
