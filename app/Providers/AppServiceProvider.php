<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
        //
    }

    public function boot()
    {
        Paginator::useBootstrapFive();

        View::composer('*', function ($view) {
            if (! auth()->check()) {
                return;
            }
            $user = auth()->user();
            $view->with('authUser', $user);
            if (! $user->isSuperAdmin()) {
                $view->with('unreadNotificationsCount', \App\Models\Notification::where('user_id', $user->id)->whereNull('read_at')->count());
            } else {
                $view->with('unreadNotificationsCount', \App\Models\Notification::where('user_id', $user->id)->whereNull('read_at')->count());
            }
        });
    }
}
