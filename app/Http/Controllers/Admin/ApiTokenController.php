<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ApiTokenController extends Controller
{
    public function index()
    {
        return view('admin.tokens', ['tokens' => ApiToken::latest('id')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:64']]);
        $plain = Str::random(48);

        $token = new ApiToken($data);
        $token->user_id = $request->user()->id;
        $token->token_hash = hash('sha256', $plain);
        $token->save();

        // Открытое значение нигде не хранится и показывается один раз.
        return redirect()->route('admin.tokens.index')->with('plain_token', $plain);
    }

    public function destroy(ApiToken $token)
    {
        $token->revoked_at ??= now();
        $token->save();

        return back()->with('success', 'Токен отозван.');
    }
}
