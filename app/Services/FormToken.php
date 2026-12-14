<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\ShortLink;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * Зашифрованный одноразовый токен формы. Хранит время выдачи и тексты,
 * которые увидел пользователь; клиент не может их прочитать или подменить.
 */
class FormToken
{
    public function issue(ShortLink $link, Poll $poll): string
    {
        return Crypt::encrypt([
            'id' => (string) Str::uuid(),
            'link' => $link->id,
            'issued' => now()->getTimestamp(),
            'questions' => $poll->questions->pluck('text', 'id')->all(),
            'options' => $poll->questions->flatMap->options->pluck('text', 'id')->all(),
        ]);
    }

    public function read(mixed $token, ShortLink $link): ?array
    {
        if (! is_string($token)) {
            return null;
        }
        try {
            $data = Crypt::decrypt($token);
        } catch (DecryptException) {
            return null;
        }

        return ($data['link'] ?? null) === $link->id ? $data : null;
    }
}
