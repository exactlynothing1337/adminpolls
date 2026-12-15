@extends('layouts.admin')
@section('title', 'Журнал действий')
@section('content')
<h1>Журнал действий</h1>
<form class="card row" method="get">
    <div class="field"><label>Пользователь</label><select name="actor"><option value="">Все</option>
        @foreach ($actors as $a)<option @selected(($filters['actor'] ?? null) === $a)>{{ $a }}</option>@endforeach</select></div>
    <div class="field"><label>Сущность</label><select name="entity"><option value="">Все</option>
        @foreach ($entities as $e)<option @selected(($filters['entity'] ?? null) === $e)>{{ $e }}</option>@endforeach</select></div>
    <div class="field"><label>С</label><input type="date" name="from" value="{{ $filters['from'] ?? '' }}"></div>
    <div class="field"><label>По</label><input type="date" name="to" value="{{ $filters['to'] ?? '' }}"></div>
    <button class="btn">Показать</button>
</form>
<div class="scroll"><table>
    <tr><th>Дата</th><th>Пользователь</th><th>IP</th><th>Действие</th><th>Сущность</th><th>Было</th><th>Стало</th></tr>
    @foreach ($logs as $log)
        <tr>
            <td>{{ \App\Support\Format::date($log->created_at, 'd.m.Y H:i:s') }}</td>
            <td>{{ $log->actor }}</td>
            <td>{{ $log->ip ?? '—' }}</td>
            <td>{{ ['created' => 'создание', 'updated' => 'изменение', 'deleted' => 'удаление'][$log->action] ?? $log->action }}</td>
            <td>{{ $log->entity_type }} #{{ $log->entity_id }}</td>
            <td class="pre">{{ $log->old_values ? json_encode($log->old_values, JSON_UNESCAPED_UNICODE) : '—' }}</td>
            <td class="pre">{{ $log->new_values ? json_encode($log->new_values, JSON_UNESCAPED_UNICODE) : '—' }}</td>
        </tr>
    @endforeach
</table></div>
{{ $logs->links() }}
@endsection
