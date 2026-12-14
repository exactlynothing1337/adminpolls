<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Answer extends Model
{
    public $timestamps = false;

    protected $fillable = ['question_id', 'question_text', 'is_answered', 'scale_value', 'text_value'];

    public function options(): HasMany
    {
        return $this->hasMany(AnswerOption::class);
    }

    /** Значение ответа так, как его видел пользователь. */
    public function display(): string
    {
        return $this->options->isNotEmpty()
            ? $this->options->sortBy('option_id')->pluck('option_text')->implode(' | ')
            : (string) ($this->scale_value ?? $this->text_value);
    }
}
