<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\PublicPollController;
use App\Models\Poll;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::prefix('admin')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [Admin\AuthController::class, 'form'])->name('login');
        Route::post('login', [Admin\AuthController::class, 'login']);
    });

    Route::middleware('auth')->name('admin.')->group(function () {
        Route::redirect('/', '/admin/polls');
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('audit', Admin\AuditController::class)->name('audit');

        Route::middleware('can:manage')->group(function () {
            Route::resource('categories', Admin\CategoryController::class)->except('show');
            Route::resource('tokens', Admin\ApiTokenController::class)->only('index', 'store', 'destroy');
        });

        Route::controller(Admin\PollController::class)->prefix('polls')->name('polls.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('trash', 'trash')->name('trash');
            Route::get('create', 'create')->name('create')->can('create', Poll::class);
            Route::post('/', 'store')->name('store')->can('create', Poll::class);
            Route::get('{poll}', 'show')->name('show')->withTrashed();
            Route::get('{poll}/edit', 'edit')->name('edit')->can('update', 'poll');
            Route::put('{poll}', 'update')->name('update')->can('update', 'poll');
            Route::delete('{poll}', 'destroy')->name('destroy')->can('delete', 'poll');
            Route::post('{poll}/status', 'status')->name('status')->can('update', 'poll');
            Route::post('{poll}/copy', 'copy')->name('copy')->can('update', 'poll');
        });

        Route::prefix('polls/{poll}')->scopeBindings()->group(function () {
            Route::middleware('can:update,poll')->controller(Admin\ShortLinkController::class)->group(function () {
                Route::get('links', 'index')->name('links.index');
                Route::post('links', 'store')->name('links.store');
                Route::patch('links/{link}', 'toggle')->name('links.toggle');
                Route::delete('links/{link}', 'destroy')->name('links.destroy');
            });

            Route::controller(Admin\ResponseController::class)->group(function () {
                Route::get('responses', 'index')->name('responses.index')->withTrashed();
                Route::get('responses/export', 'export')->name('responses.export')->withTrashed();
                Route::patch('responses/{response}', 'exclude')->name('responses.exclude')->can('update', 'poll');
            });

            Route::get('stats', Admin\StatsController::class)->name('stats')->withTrashed();
        });
    });
});

// Публичные маршруты: только по короткому коду.
Route::get('{code}', [PublicPollController::class, 'show'])->where('code', '[a-f0-9]{12}')->name('poll.show');
Route::post('{code}', [PublicPollController::class, 'submit'])->where('code', '[a-f0-9]{12}')
    ->middleware('throttle:poll-submit')->name('poll.submit');
