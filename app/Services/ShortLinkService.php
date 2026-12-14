<?php

namespace App\Services;

use App\Models\Poll;
use App\Models\ShortLink;
use App\Support\CodeGenerator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

class ShortLinkService
{
    public function __construct(private CodeGenerator $codes) {}

    public function create(Poll $poll, array $data): ShortLink
    {
        for ($attempt = 1; $attempt <= config('polls.code_attempts'); $attempt++) {
            $link = new ShortLink($data);
            $link->poll_id = $poll->id;
            $link->code = $this->codes->generate();

            try {
                // Уникальность гарантирует индекс БД: проверка «до вставки» не атомарна.
                $link->save();

                return $link;
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }

        throw ValidationException::withMessages(['title' => 'Не удалось сгенерировать уникальный код. Попробуйте ещё раз.']);
    }
}
