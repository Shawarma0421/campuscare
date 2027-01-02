<?php

namespace App\Providers;

use App\Models\Comment;
use App\Models\Issue;
use App\Models\User;
use App\Observers\CommentObserver;
use App\Observers\IssueObserver;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Admin-only areas from the brief
        Gate::define('manage-users', fn (User $user) => $user->isAdmin());
        Gate::define('manage-settings', fn (User $user) => $user->isAdmin());
        Gate::define('view-analytics', fn (User $user) => $user->isAdmin());
        Gate::define('moderate-comments', fn (User $user) => $user->isAdmin());

        // Send notifications when issues change or comments are posted
        Issue::observe(IssueObserver::class);
        Comment::observe(CommentObserver::class);
    }
}
