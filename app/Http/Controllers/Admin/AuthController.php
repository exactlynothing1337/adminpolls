<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function form()
    {
        return view('admin.login');
    }

    public function login(LoginRequest $request)
    {
        // Ключ «логин + IP».
        $key = 'login:'.hash('sha256', mb_strtolower($request->input('login')).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'login' => 'Слишком много попыток. Повторите через '.RateLimiter::availableIn($key).' сек.',
            ]);
        }

        if (! Auth::attempt($request->only('login', 'password'))) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages(['login' => RateLimiter::tooManyAttempts($key, 5)
                ? 'Слишком много попыток. Повторите через '.RateLimiter::availableIn($key).' сек.'
                : 'Неверный логин или пароль.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.polls.index'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
