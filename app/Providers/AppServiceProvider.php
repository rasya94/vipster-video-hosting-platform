<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::defaultSimpleView('partials.pagination');
        Paginator::defaultView('partials.pagination');

        // Right-hand rail in the layout: the signed-in user's subscribed authors.
        View::composer('layouts.app', function ($view) {
            $view->with('railChannels', auth()->user()?->subscriptions()->latest('subscriptions.created_at')->take(8)->get() ?? collect());
        });
    }
}
