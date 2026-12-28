<?php

namespace App\Providers;

use App\Models\Announcement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View;
use Illuminate\Support\Facades\View as ViewFacade;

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
        Paginator::useBootstrapFive();

        ViewFacade::composer('components.dashboard-header-actions', function (View $view): void {
            $user = Auth::user();
            $unreadNotificationCount = $user && $user->hasPermission('notifications.view')
                ? Announcement::query()
                    ->visibleTo($user)
                    ->whereDoesntHave('reads', fn ($query) => $query->where('user_id', $user->id))
                    ->count()
                : 0;

            $view->with('unreadNotificationCount', $unreadNotificationCount);
        });
    }
}
