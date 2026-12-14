<?php

namespace App\Support;

/** Вариант 7: 12 символов [a-f0-9]. random_bytes — криптографически стойкий источник. */
class CodeGenerator
{
    public function generate(): string
    {
        return bin2hex(random_bytes(intdiv(config('polls.code_length'), 2)));
    }
}
