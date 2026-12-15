@extends('layouts.admin')
@section('title', 'API-токены')
@section('content')
<h1>API-токены</h1>
@if (session('plain_token'))<div class="flash">Скопируйте токен сейчас, повторно он не показывается:<br><strong>{{ session('plain_token') }}</strong></div>@endif
<form class="card row" method="post" action="{{ route('admin.tokens.store') }}">
    @csrf
    <div class="field"><label>Название</label><input type="text" name="name" maxlength="64">@error('name')<p class="err">{{ $message }}</p>@enderror</div>
    <button class="btn">Создать токен</button>
</form>
<div class="scroll"><table>
    <tr><th>Название</th><th>Создан</th><th>Использован</th><th>Состояние</th></tr>
    @foreach ($tokens as $token)
        <tr>
            <td>{{ $token->name }}</td>
            <td>{{ \App\Support\Format::date($token->created_at) }}</td>
            <td>{{ \App\Support\Format::date($token->last_used_at) }}</td>
            <td>@if ($token->revoked_at) отозван {{ \App\Support\Format::date($token->revoked_at) }} @else
                <form method="post" action="{{ route('admin.tokens.destroy', $token) }}">@csrf @method('delete')<button class="btn danger">Отозвать</button></form>
            @endif</td>
        </tr>
    @endforeach
</table></div>
@endsection
