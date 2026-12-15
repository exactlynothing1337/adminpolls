<?php

use App\Http\Controllers\Api\StatsController;
use App\Http\Middleware\AuthenticateApiToken;
use Illuminate\Support\Facades\Route;

Route::get('polls/{poll}/stats', StatsController::class)
    ->whereNumber('poll')
    ->middleware([AuthenticateApiToken::class, 'throttle:api-stats']);
