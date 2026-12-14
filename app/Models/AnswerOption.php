<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnswerOption extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = ['option_id', 'option_text'];
}
