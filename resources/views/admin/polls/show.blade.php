@extends('layouts.admin')
@section('title', $poll->title)
@section('content')
@include('partials.tabs')
<div class="card">
    <p class="pre">{{ $poll->description }}</p>
    <p>Категория: {{ $poll->category->title }}. Статус: <span class="badge">{{ \App\Models\Poll::STATUSES[$poll->status] }}</span></p>
    <p>Период: {{ \App\Support\Format::date($poll->starts_at) }} — {{ \App\Support\Format::date($poll->ends_at) }} ({{ config('polls.timezone') }})
        @if ($poll->auto_publish), автопубликация включена @endif</p>
    @can('update', $poll)
        <form method="post" action="{{ route('admin.polls.status', $poll) }}">
            @csrf
            <input type="hidden" name="status" value="{{ $poll->status === 'published' ? 'closed' : 'published' }}">
            <button class="btn">{{ $poll->status === 'published' ? 'Закрыть опрос' : 'Опубликовать' }}</button>
        </form>
    @endcan
</div>
@foreach ($poll->questions as $question)
    <div class="card q">
        <h2>{{ $loop->iteration }}. {{ $question->text }}{{ $question->is_required ? ' *' : '' }}</h2>
        <p class="muted">{{ \App\Models\Question::TYPES[$question->type] }}
            @if ($question->type === 'multiple'), от {{ $question->min_choices }} до {{ $question->max_choices }} @endif
            @if ($question->type === 'scale'), от 1 до {{ $question->scale_max }} @endif</p>
        @if ($question->hasOptions())<ul>@foreach ($question->options as $option)<li>{{ $option->text }}</li>@endforeach</ul>@endif
    </div>
@endforeach
@endsection
