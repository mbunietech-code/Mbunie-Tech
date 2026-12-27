<?php

namespace App\Providers;

use App\Models\Setting;
use App\Support\Access;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('partials.pager');

        // Reset links open the public website's own page.
        ResetPassword::createUrlUsing(fn ($user, string $token) => rtrim(config('site.url'), '/')
            .'/reset-password/'.$token.'?email='.urlencode($user->getEmailForPasswordReset()));

        // Record slow queries. Bound values are left out so no personal data is logged.
        $slow = (int) config('database.slow_query_ms');
        if ($slow > 0) {
            DB::listen(function (QueryExecuted $query) use ($slow) {
                if ($query->time >= $slow) {
                    Log::warning('Slow query', ['ms' => round($query->time), 'sql' => $query->sql]);
                }
            });
        }

        // Outside production, report N+1 lazy loads in the log without breaking the page.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation) {
            Log::warning('Lazy loaded relation', ['model' => $model::class, 'relation' => $relation]);
        });

        // Pages run before their layout, so those that use $can are listed too.
        View::composer(['layouts.*', 'employees.*', 'admin.*', 'messages.*', 'clients.*', 'portal.*'], function ($view) {
            $user = auth()->user();
            $access = app(Access::class);

            $view->with([
                'company' => Setting::value_('company_name'),
                'can' => fn (string $ability) => $user && $access->can($user, $ability),
                'unread' => $user ? $user->unreadNotifications()->count() : 0,
            ]);
        });
    }
}
