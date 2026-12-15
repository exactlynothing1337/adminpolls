@extends('layouts.public')
@section('title', $poll->title)
@section('content')
<div class="card">
    <h1>{{ $poll->title }}</h1>
    <p class="muted">{{ $poll->category->title }}</p>
    <p class="pre">{{ $poll->description }}</p>
</div>
@error('answers')<p class="flash bad">{{ $message }}</p>@enderror
<form id="answers" method="post" action="/{{ $code }}">
    @csrf
    <input type="hidden" name="form_token" value="{{ $formToken }}">
    @foreach ($poll->questions as $q)
        @php
            $old = old("answers.{$q->id}");
            $messages = array_merge($errors->get("answers.{$q->id}"), \Illuminate\Support\Arr::flatten($errors->get("answers.{$q->id}.*")));
        @endphp
        <fieldset class="card q" data-type="{{ $q->type }}" data-required="{{ (int) $q->is_required }}" data-min="{{ $q->min_choices }}" data-max="{{ $q->max_choices }}">
            <h2>{{ $loop->iteration }}. {{ $q->text }} @if ($q->is_required)<span aria-label="обязательный">*</span>@endif</h2>
            @foreach ($messages as $message)<p class="err">{{ $message }}</p>@endforeach
            @if ($q->type === 'single')
                @foreach ($q->options as $o)
                    <label class="choice"><input type="radio" name="answers[{{ $q->id }}]" value="{{ $o->id }}" @checked(is_scalar($old) && (string) $old === (string) $o->id)> {{ $o->text }}</label>
                @endforeach
            @elseif ($q->type === 'multiple')
                <p class="muted">Выберите от {{ $q->min_choices }} до {{ $q->max_choices }}.</p>
                @foreach ($q->options as $o)
                    <label class="choice"><input type="checkbox" name="answers[{{ $q->id }}][]" value="{{ $o->id }}" @checked(is_array($old) && in_array((string) $o->id, $old, true))> {{ $o->text }}</label>
                @endforeach
            @elseif ($q->type === 'scale')
                <div class="scale">
                    @for ($i = 1; $i <= $q->scale_max; $i++)
                        <label class="choice"><input type="radio" name="answers[{{ $q->id }}]" value="{{ $i }}" @checked(is_scalar($old) && (string) $old === (string) $i)> {{ $i }}</label>
                    @endfor
                </div>
            @else
                <textarea name="answers[{{ $q->id }}]" rows="4" maxlength="500" style="width:100%">{{ is_string($old) ? $old : '' }}</textarea>
            @endif
        </fieldset>
    @endforeach
    <div class="finish"><button class="btn" id="finish">Завершить опрос</button><span id="left" class="muted" aria-live="polite"></span></div>
</form>
<script>
(() => {
    const form = document.getElementById('answers'), button = document.getElementById('finish');
    const done = q => {
        if (q.dataset.type === 'text') return q.querySelector('textarea').value.trim() !== '';
        const n = q.querySelectorAll('input:checked').length;
        return q.dataset.type === 'multiple' ? n >= +q.dataset.min && n <= +q.dataset.max : n === 1;
    };
    const update = () => {
        const left = [...form.querySelectorAll('fieldset[data-required="1"]')].filter(q => !done(q)).length;
        button.disabled = left > 0;
        document.getElementById('left').textContent = left ? `Осталось обязательных вопросов: ${left}` : '';
    };
    form.addEventListener('input', update);
    form.addEventListener('submit', () => button.disabled = true);
    addEventListener('pageshow', update);
    update();
})();
</script>
@endsection
