<?php

namespace App\Providers;

use App\Models\Banner;
use App\Models\Country;
use App\Models\Faq;
use App\Models\Host;
use App\Models\Island;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\Review;
use App\Models\Testimonial;
use App\Models\User;
use App\Support\PageCache;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Spatie\LaravelSettings\Events\SettingsSaved;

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
        // 60/min anonymous (per IP), 120/min signed in, or the partner key's own limit.
        RateLimiter::for('v1', function (Request $request) {
            if ($key = $request->attributes->get('api_key')) {
                return Limit::perMinute($key->rate_limit_per_minute)->by('key:'.$key->id);
            }

            $user = $request->user('sanctum');

            return $user
                ? Limit::perMinute(120)->by('user:'.$user->id)
                : Limit::perMinute(60)->by('ip:'.$request->ip());
        });

        // Any content change clears the guest page cache, so edits show up immediately.
        $clear = fn () => PageCache::flush();
        foreach ([Island::class, Page::class, Menu::class, Banner::class, Faq::class, Testimonial::class, Country::class, Host::class, Review::class, Redirect::class] as $model) {
            $model::saved($clear);
            $model::deleted($clear);
        }
        Event::listen(SettingsSaved::class, $clear);

        // API docs (/docs/api): open outside production, admins only in production.
        Gate::define('viewApiDocs', fn (?User $user = null) => ! app()->isProduction() || $user?->hasAnyRole(['super_admin', 'admin']));
    }
}
