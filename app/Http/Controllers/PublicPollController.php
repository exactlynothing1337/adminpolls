<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubmitPollRequest;
use App\Models\ShortLink;
use App\Services\FormToken;
use App\Services\LinkGuard;
use App\Services\SubmissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class PublicPollController extends Controller
{
    public function __construct(private LinkGuard $guard, private FormToken $tokens) {}

    public function show(Request $request, string $code)
    {
        $link = $this->find($code);

        // Страница «спасибо» после Post/Redirect/Get.
        if ($link && session('completed') === $link->id) {
            return response()->view('public.message', ['message' => 'Спасибо за прохождение опроса']);
        }
        if ($denied = $this->guard->check($link, $this->passed($request, $link))) {
            return $this->deny($denied);
        }

        // Переход считается не чаще раза в 30 минут для одного браузера.
        if (! $request->cookie("visit_{$link->id}")) {
            ShortLink::whereKey($link->id)->toBase()->increment('visits_count');
            Cookie::queue("visit_{$link->id}", '1', config('polls.visit_window_minutes'));
        }

        $poll = $link->poll->load('category', 'questions.options');
        // После ошибки валидации сохраняем исходный токен, чтобы время выдачи не сбрасывалось.
        $old = $request->old('form_token');
        $token = $this->tokens->read($old, $link) ? $old : $this->tokens->issue($link, $poll);

        return response()->view('public.poll', ['poll' => $poll, 'code' => $code, 'formToken' => $token])
            ->header('Cache-Control', 'no-store');
    }

    public function submit(Request $request, string $code, SubmissionService $submissions)
    {
        $link = $this->find($code);
        $token = $link ? $this->tokens->read($request->input('form_token'), $link) : null;

        if ($denied = $this->guard->check($link, $this->passed($request, $link))) {
            // Повторная отправка уже принятой формы (двойной клик) — не ошибка.
            $repeat = $token && in_array($denied['status'], [200, 403], true) && $submissions->isDuplicate($token['id']);

            return $repeat ? $this->thanks($link, $code) : $this->deny($denied);
        }

        // Правила строятся по вопросам опроса; ошибки возвращают к форме (или 422 для JSON).
        $form = app(SubmitPollRequest::class);

        if (! $token) {
            abort_if($request->expectsJson(), 422, 'Форма устарела.');

            return redirect()->route('poll.show', $code)->withInput($request->except('form_token'))
                ->withErrors(['answers' => 'Форма устарела, отправьте ответы ещё раз.']);
        }

        $denied = $submissions->submit($link->id, $token, $form->answers(), $request->ip(), (string) $request->userAgent());

        return $denied ? $this->deny($denied) : $this->thanks($link, $code);
    }

    private function find(string $code): ?ShortLink
    {
        return ShortLink::withTrashed()->where('code', $code)->first();
    }

    private function passed(Request $request, ?ShortLink $link): bool
    {
        return $link !== null && $request->cookie("passed_{$link->id}") !== null;
    }

    private function deny(array $denied)
    {
        return response()->view($denied['view'], $denied['data'], $denied['status']);
    }

    private function thanks(ShortLink $link, string $code)
    {
        // Cookie шифруется и подписывается middleware EncryptCookies.
        Cookie::queue("passed_{$link->id}", '1', 60 * 24 * 365);

        return redirect()->route('poll.show', $code)->with('completed', $link->id);
    }
}
