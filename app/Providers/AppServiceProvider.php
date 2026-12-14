<?php

namespace App\Providers;

use App\Models;
use App\Observers\AuditObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        foreach ([
            Models\Category::class, Models\Poll::class, Models\Question::class, Models\Option::class,
            Models\ShortLink::class, Models\Response::class, Models\ApiToken::class,
        ] as $model) {
            $model::observe(AuditObserver::class);
        }

        // Разделы, доступные только администратору и не привязанные к модели с политикой.
        Gate::define('manage', fn (Models\User $user) => $user->isAdmin());

        RateLimiter::for('poll-submit', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
        RateLimiter::for('api-stats', fn (Request $r) => Limit::perMinute(60)->by($r->attributes->get('api_token_id')));

        Paginator::defaultView('partials.pagination');
    }
}
