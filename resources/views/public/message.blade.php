@extends('layouts.public')
@section('content')
<div class="card">
    <h1>{{ $message }}</h1>
    @if (! empty($startsAt))
        <p>Начало: {{ \App\Support\Format::date($startsAt) }} ({{ config('polls.timezone') }})</p>
    @endif
</div>
@endsection
