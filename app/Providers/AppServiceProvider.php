<?php

namespace App\Providers;

use App\Models\Organization;
use App\Tenancy\TenantContext;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as IlluminateView;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TenantContext::class, fn () => new TenantContext);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->isProduction() || str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Carbon::setLocale(config('app.locale', 'id'));

        RateLimiter::for('heavy-actions', function (Request $request) {
            return Limit::perMinute(30)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        RateLimiter::for('public-rsvp', function (Request $request) {
            $slug = (string) $request->route('slug', 'event');
            $code = strtoupper(trim((string) $request->input('access_code', '')));
            $ip = (string) $request->ip();

            $limits = [
                Limit::perMinute(10)->by("rsvp-ip:{$slug}:{$ip}"),
            ];

            if ($code !== '') {
                $limits[] = Limit::perMinute(5)->by("rsvp-code:{$slug}:{$code}");
            }

            return $limits;
        });

        View::composer('layouts.app', function (IlluminateView $view): void {
            $user = Auth::user();
            $organizations = $user?->isSuperAdmin()
                ? Organization::query()->orderBy('name')->get()
                : collect();

            $view->with('switcherOrganizations', $organizations);
            $view->with('activeOrganizationId', app(TenantContext::class)->resolveOrganizationId());
        });
    }
}
