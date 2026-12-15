<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next)
    {
        $plain = $request->bearerToken();
        $token = $plain ? ApiToken::where('token_hash', hash('sha256', $plain))->whereNull('revoked_at')->first() : null;

        if (! $token) {
            return response()->json(['message' => 'Unauthenticated.'], 401, ['WWW-Authenticate' => 'Bearer']);
        }

        ApiToken::whereKey($token->id)->toBase()->update(['last_used_at' => now()]);
        $request->attributes->set('api_token_id', $token->id);

        return $next($request);
    }
}
