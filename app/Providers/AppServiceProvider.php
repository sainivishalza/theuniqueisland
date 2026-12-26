<?php

namespace App\Providers;

use App\Actions\Mail\KeepOwnerMailInSiteMailbox;
use App\Actions\Mail\RecordSentMail;
use App\Actions\Media\StripImageMetadata;
use App\Actions\Media\WatermarkPhoto;
use App\Models\Banner;
use App\Models\Country;
use App\Models\CountryGuide;
use App\Models\Faq;
use App\Models\Host;
use App\Models\Island;
use App\Models\IslandQuestion;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Provider;
use App\Models\Redirect;
use App\Models\Review;
use App\Models\Testimonial;
use App\Models\User;
use App\Settings\AgentSettings;
use App\Settings\IntegrationSettings;
use App\Support\Agent\AgentBrain;
use App\Support\Agent\OpenAiCompatibleBrain;
use App\Support\PageCache;
use App\Support\SlowLog;
use Filament\Tables\Table;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\LaravelSettings\Events\SettingsSaved;
use Spatie\MediaLibrary\Conversions\Events\ConversionHasBeenCompletedEvent;
use Spatie\MediaLibrary\MediaCollections\Events\MediaHasBeenAddedEvent;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AgentBrain::class, OpenAiCompatibleBrain::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Every admin table reads as cards on a phone, instead of scrolling sideways past its own buttons.
        Table::configureUsing(fn (Table $table) => $table->stackedOnMobile());

        // The owner's switches in Admin, AI agent settings take over from config/agent.php once saved.
        $this->app->booted(fn () => AgentSettings::applyToConfig());
        $this->app->booted(fn () => IntegrationSettings::applyToConfig());
        DB::listen(function ($query) {
            if ($query->time >= 500) {
                SlowLog::query($query->sql, $query->time);
            }
        });

        // Outside production a field missing from a model's $fillable list raises an error, so tests catch it. The live site never fails a request over it.
        Model::preventSilentlyDiscardingAttributes(! app()->isProduction());

        // Sign-in attempts are counted per account AND address, so an attacker cannot lock a victim out and cannot guess many accounts either.
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by('login:'.mb_strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(30)->by('login-ip:'.$request->ip()),
        ]);

        // One password rule everywhere. The breached-password lookup calls an outside service, so it runs in production only.
        Password::defaults(fn () => app()->isProduction() ? Password::min(12)->uncompromised() : Password::min(12));

        Event::listen(ConversionHasBeenCompletedEvent::class, fn (ConversionHasBeenCompletedEvent $e) => app(WatermarkPhoto::class)($e->media, $e->conversion->getName()));

        // Island packs uploaded in the admin carry photos, so temporary uploads may be larger than the usual 12 MB.
        config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:614400']]);

        // Camera and location data is removed from every uploaded picture.
        Event::listen(MediaHasBeenAddedEvent::class, fn (MediaHasBeenAddedEvent $e) => app(StripImageMetadata::class)($e->media));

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
        foreach ([Island::class, Page::class, Menu::class, Banner::class, Faq::class, Testimonial::class, Country::class, Host::class, Review::class, Redirect::class, IslandQuestion::class, CountryGuide::class, Provider::class] as $model) {
            $model::saved($clear);
            $model::deleted($clear);
        }
        Event::listen(SettingsSaved::class, $clear);
        Event::listen(MessageSending::class, [KeepOwnerMailInSiteMailbox::class, 'handle']);
        Event::listen(MessageSent::class, [RecordSentMail::class, 'handle']);

        // API docs (/docs/api): open outside production, admins only in production.
        Gate::define('viewApiDocs', fn (?User $user = null) => ! app()->isProduction() || $user?->hasAnyRole(['super_admin', 'admin']));
    }
}
