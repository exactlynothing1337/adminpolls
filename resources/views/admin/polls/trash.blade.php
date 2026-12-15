@extends('layouts.admin')
@section('title', 'Удалённые опросы')
@section('content')
<h1>Удалённые опросы</h1>
<div class="scroll"><table>
    <tr><th>Заголовок</th><th>Категория</th><th>Ответов</th><th>Удалён</th><th></th></tr>
    @forelse ($polls as $poll)
        <tr>
            <td><a href="{{ route('admin.polls.show', $poll->id) }}">{{ $poll->title }}</a></td>
            <td>{{ $poll->category->title }}</td>
            <td>{{ $poll->responses_count }}</td>
            <td>{{ \App\Support\Format::date($poll->deleted_at) }}</td>
            <td><a href="{{ route('admin.responses.index', $poll->id) }}">Ответы</a> <a href="{{ route('admin.stats', $poll->id) }}">Статистика</a></td>
        </tr>
    @empty
        <tr><td colspan="5">Удалённых опросов нет.</td></tr>
    @endforelse
</table></div>
{{ $polls->links() }}
@endsection
