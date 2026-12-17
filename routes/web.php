<?php

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Host\AvailabilityController;
use App\Http\Controllers\Host\BecomeHostController;
use App\Http\Controllers\Host\DashboardController;
use App\Http\Controllers\Host\EnquiryInboxController;
use App\Http\Controllers\Host\IslandWizardController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CompareController;
use App\Http\Controllers\Web\CurrencyController;
use App\Http\Controllers\Web\EnquiryController;
use App\Http\Controllers\Web\FavouriteController;
use App\Http\Controllers\Web\GuideController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\HostController;
use App\Http\Controllers\Web\IslandController;
use App\Http\Controllers\Web\NearbyController;
use App\Http\Controllers\Web\PageController;
use App\Http\Controllers\Web\PasswordResetController;
use App\Http\Controllers\Web\ReviewController;
use App\Http\Controllers\Web\SavedSearchController;
use App\Http\Controllers\Web\SocialAuthController;
use Illuminate\Support\Facades\Route;
use Spatie\Honeypot\ProtectAgainstSpam;

Route::get('/', HomeController::class)->name('home');

Route::get('/islands', [IslandController::class, 'index'])->name('islands.index');
Route::get('/buy', [IslandController::class, 'index'])->defaults('listing', 'sale')->name('islands.buy');
Route::get('/rent', [IslandController::class, 'index'])->defaults('listing', 'rent')->name('islands.rent');
Route::get('/island/{slug}', [IslandController::class, 'show'])->name('islands.show');
Route::post('/island/{island:slug}/enquiry', [EnquiryController::class, 'store'])
    ->middleware(['throttle:6,1', ProtectAgainstSpam::class])->name('enquiries.store');

Route::get('/compare', [CompareController::class, 'index'])->name('compare');
Route::get('/currency/{code}', CurrencyController::class)->name('currency');

Route::get('/hosts', [HostController::class, 'index'])->name('hosts.index');
Route::get('/hosts/{host}', [HostController::class, 'show'])->name('hosts.show');

Route::get('/islands-near', NearbyController::class)->name('islands.near');
Route::get('/guides', [GuideController::class, 'index'])->name('guides.index');
Route::get('/guides/{slug}', [GuideController::class, 'show'])->name('guides.show');
Route::get('/locale/{code}', function (string $code) {
    abort_unless(in_array($code, config('app.supported_locales'), true), 404);
    session(['locale' => $code]);

    return back();
})->name('locale');

Route::get('/host/become', [BecomeHostController::class, 'show'])->name('host.become');

Route::get('/faq', [PageController::class, 'faq'])->name('faq');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');

    Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', fn (string $token) => view('auth.reset-password', ['token' => $token, 'email' => request('email')]))->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');

    if (config('services.google.client_id')) {
        Route::get('/auth/google', [SocialAuthController::class, 'redirect'])->name('auth.google');
        Route::get('/auth/google/callback', [SocialAuthController::class, 'callback']);
    }
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/account/favourites', [FavouriteController::class, 'index'])->name('favourites.index');
    Route::get('/account/searches', [SavedSearchController::class, 'index'])->name('searches.index');
    Route::post('/account/searches', [SavedSearchController::class, 'store'])->name('searches.store');
    Route::delete('/account/searches/{id}', [SavedSearchController::class, 'destroy'])->name('searches.destroy');
    Route::post('/island/{island:slug}/favourite', [FavouriteController::class, 'toggle'])->name('favourites.toggle');
    Route::get('/account', [AccountController::class, 'index'])->name('account.index');
    Route::get('/account/enquiries', [AccountController::class, 'enquiries'])->name('account.enquiries');
    Route::get('/account/profile', [AccountController::class, 'profile'])->name('account.profile');
    Route::put('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::delete('/account', [AccountController::class, 'destroy'])->name('account.destroy');
    Route::post('/island/{island:slug}/review', [ReviewController::class, 'store'])->name('reviews.store');

    Route::post('/host/apply', [BecomeHostController::class, 'apply'])->name('host.apply');

    Route::middleware('host')->prefix('host')->name('host.')->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::post('/islands', [IslandWizardController::class, 'create'])->name('islands.create');
        Route::get('/islands/{island}/wizard/{step}', [IslandWizardController::class, 'show'])->whereNumber('step')->name('islands.wizard');
        Route::post('/islands/{island}/wizard/{step}', [IslandWizardController::class, 'save'])->whereNumber('step')->name('islands.wizard.save');
        Route::post('/islands/{island}/submit', [IslandWizardController::class, 'submit'])->name('islands.submit');
        Route::post('/islands/{island}/status', [IslandWizardController::class, 'status'])->name('islands.status');
        Route::delete('/islands/{island}/media/{media}', [IslandWizardController::class, 'destroyMedia'])->name('islands.media.destroy');
        Route::get('/islands/{island}/availability', [AvailabilityController::class, 'index'])->name('availability');
        Route::post('/islands/{island}/availability', [AvailabilityController::class, 'store'])->name('availability.store');
        Route::delete('/islands/{island}/availability/{block}', [AvailabilityController::class, 'destroy'])->name('availability.destroy');
        Route::get('/enquiries', [EnquiryInboxController::class, 'index'])->name('enquiries');
        Route::patch('/enquiries/{enquiry}', [EnquiryInboxController::class, 'update'])->name('enquiries.update');
    });
});

// Must stay last: any single-segment slug may be a CMS page; unknown ones 404 (or redirect via the redirects table).
Route::get('/{slug}', [PageController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('page');
