@extends('layouts.admin')
@section('title', $poll->exists ? 'Редактирование опроса' : 'Новый опрос')
@section('content')
@php
    $full = $level === \App\Services\PollService::FULL;
    $textsOnly = $level === \App\Services\PollService::TEXTS_ONLY;
    $date = fn ($field) => old($field, $poll->{$field} ? \App\Support\Format::date($poll->{$field}, 'Y-m-d\TH:i') : '');
    $questions = old('questions') ?? ($poll->exists
        ? $poll->questions->map(fn ($q) => $q->only('id', 'type', 'text', 'is_required', 'min_choices', 'max_choices', 'scale_max')
            + ['options' => $q->options->map->only('id', 'text')->all()])->all()
        : []);
@endphp
<h1>{{ $poll->exists ? 'Редактирование опроса' : 'Новый опрос' }}</h1>
@if ($textsOnly)<p class="flash">Есть ответы: можно менять только заголовок, описание, период и тексты.</p>
@elseif (! $full)<p class="flash">Опрос уже не черновик: состав вопросов и их параметры менять нельзя.</p>@endif
@error('questions')<p class="flash bad">{{ $message }}</p>@enderror

<form id="poll" method="post" action="{{ $poll->exists ? route('admin.polls.update', $poll) : route('admin.polls.store') }}" novalidate>
    @csrf @if ($poll->exists) @method('put') @endif
    <input type="hidden" name="questions_json" id="json">
    <div class="card">
        <div class="field"><label for="title">Заголовок</label><input type="text" id="title" name="title" value="{{ old('title', $poll->title) }}">
            @error('title')<p class="err">{{ $message }}</p>@enderror</div>
        <div class="field"><label for="description">Описание</label><textarea id="description" name="description" rows="4">{{ old('description', $poll->description) }}</textarea>
            @error('description')<p class="err">{{ $message }}</p>@enderror</div>
        <div class="field"><label for="category_id">Категория</label>
            <select id="category_id" name="category_id" @disabled($textsOnly)>
                <option value="">Выберите</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected((int) old('category_id', $poll->category_id) === $c->id)>{{ $c->title }}</option>@endforeach
            </select>
            @if ($textsOnly)<input type="hidden" name="category_id" value="{{ $poll->category_id }}">@endif
            @error('category_id')<p class="err">{{ $message }}</p>@enderror</div>
        <div class="row">
            <div class="field"><label for="starts_at">Начало ({{ config('polls.timezone') }})</label><input type="datetime-local" id="starts_at" name="starts_at" value="{{ $date('starts_at') }}">
                @error('starts_at')<p class="err">{{ $message }}</p>@enderror</div>
            <div class="field"><label for="ends_at">Окончание</label><input type="datetime-local" id="ends_at" name="ends_at" value="{{ $date('ends_at') }}">
                @error('ends_at')<p class="err">{{ $message }}</p>@enderror</div>
        </div>
        @if ($full)
            <p><label><input type="checkbox" name="auto_publish" value="1" @checked(old('auto_publish', $poll->auto_publish))> Опубликовать автоматически в момент начала</label></p>
        @endif
    </div>

    <h2>Вопросы</h2>
    <div id="questions"></div>
    <p>
        <button type="button" class="btn alt" id="add" @disabled(! $full)>Добавить вопрос</button>
        <button class="btn">Сохранить опрос</button>
    </p>
</form>

<template id="question">
    <fieldset class="card q">
        <div class="row">
            <div class="field"><label>Тип</label><select data-f="type">
                @foreach (\App\Models\Question::TYPES as $v => $label)<option value="{{ $v }}">{{ $label }}</option>@endforeach
            </select></div>
            <label><input type="checkbox" data-f="is_required" checked> Обязательный</label>
            <button type="button" class="btn alt" data-act="up" title="Выше">Выше</button>
            <button type="button" class="btn alt" data-act="down" title="Ниже">Ниже</button>
            <button type="button" class="btn danger" data-act="remove">Удалить вопрос</button>
        </div>
        <div data-err="type"></div>
        <div class="field"><label>Вопрос</label><input type="text" data-f="text"><div data-err="text"></div></div>
        <div data-for="multiple" class="row">
            <label>Минимум <input type="number" data-f="min_choices" min="1" max="6" value="1"></label>
            <label>Максимум <input type="number" data-f="max_choices" min="1" max="6" value="2"></label>
        </div>
        <div data-err="min_choices"></div><div data-err="max_choices"></div>
        <div data-for="scale"><label>Шкала до <select data-f="scale_max"><option>5</option><option>10</option></select></label><div data-err="scale_max"></div></div>
        <div data-for="single multiple">
            <div data-options></div><div data-err="options"></div>
            <button type="button" class="btn alt" data-act="add-option">Добавить вариант</button>
        </div>
    </fieldset>
</template>
<template id="option">
    <div data-option>
        <div class="opt"><input type="text" placeholder="Текст варианта"><button type="button" class="btn danger" data-act="remove-option">Убрать</button></div>
        <div data-err></div>
    </div>
</template>

<script>
(() => {
    const data = {{ \Illuminate\Support\Js::from(array_values($questions)) }};
    const errors = {{ \Illuminate\Support\Js::from($errors->toArray()) }};
    const level = {{ \Illuminate\Support\Js::from($level) }};
    const list = document.getElementById('questions');
    const clone = id => document.getElementById(id).content.firstElementChild.cloneNode(true);
    const field = (el, name) => el.querySelector(`[data-f="${name}"]`);
    const showError = (box, key) => (errors[key] || []).forEach(message => {
        const p = document.createElement('p');
        p.className = 'err';
        p.textContent = message;
        box.append(p);
    });
    const sync = q => q.querySelectorAll('[data-for]').forEach(
        block => block.hidden = !block.dataset.for.split(' ').includes(field(q, 'type').value));

    function addOption(q, option = {}, key = null) {
        const row = clone('option');
        row.dataset.id = option.id ?? '';
        row.querySelector('input').value = option.text ?? '';
        if (level !== 'full') row.querySelector('button').disabled = true;
        if (key) showError(row.querySelector('[data-err]'), key);
        q.querySelector('[data-options]').append(row);
    }

    function addQuestion(source = null, i = null) {
        const q = clone('question');
        if (source) {
            q.dataset.id = source.id ?? '';
            for (const name of ['type', 'text', 'min_choices', 'max_choices', 'scale_max']) {
                if (source[name] != null) field(q, name).value = source[name];
            }
            field(q, 'is_required').checked = !!Number(source.is_required);
            (source.options || []).forEach((o, j) => addOption(q, o, `questions.${i}.options.${j}.text`));
            q.querySelectorAll('[data-err]:not([data-option] [data-err])').forEach(
                box => showError(box, `questions.${i}.${box.dataset.err}`));
        } else {
            addOption(q);
            addOption(q);
        }
        if (level !== 'full') {
            q.querySelectorAll('select, input[type=number], input[type=checkbox], [data-act="remove"], [data-act="add-option"]')
                .forEach(el => el.disabled = true);
        }
        if (level === 'texts') q.querySelectorAll('[data-act="up"], [data-act="down"]').forEach(el => el.disabled = true);
        sync(q);
        list.append(q);
    }

    list.addEventListener('change', e => e.target.dataset.f === 'type' && sync(e.target.closest('fieldset')));
    list.addEventListener('click', e => {
        const act = e.target.dataset.act, q = e.target.closest('fieldset');
        if (act === 'remove') q.remove();
        if (act === 'up' && q.previousElementSibling) q.previousElementSibling.before(q);
        if (act === 'down' && q.nextElementSibling) q.nextElementSibling.after(q);
        if (act === 'add-option' && q.querySelectorAll('[data-option]').length < 6) addOption(q);
        if (act === 'remove-option') e.target.closest('[data-option]').remove();
    });
    document.getElementById('add').addEventListener('click', () => addQuestion());
    document.getElementById('poll').addEventListener('submit', () => {
        document.getElementById('json').value = JSON.stringify([...list.children].map(q => {
            const type = field(q, 'type').value;
            const item = {
                id: q.dataset.id || null, type,
                text: field(q, 'text').value,
                is_required: field(q, 'is_required').checked,
            };
            if (type === 'multiple') {
                item.min_choices = field(q, 'min_choices').value;
                item.max_choices = field(q, 'max_choices').value;
            }
            if (type === 'scale') item.scale_max = field(q, 'scale_max').value;
            if (type === 'single' || type === 'multiple') {
                item.options = [...q.querySelectorAll('[data-option]')].map(
                    row => ({ id: row.dataset.id || null, text: row.querySelector('input').value }));
            }
            return item;
        }));
    });

    data.length ? data.forEach(addQuestion) : addQuestion();
})();
</script>
@endsection
