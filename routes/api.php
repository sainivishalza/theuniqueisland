<?php

use App\Http\Controllers\Api\V1;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware(['api.key', 'throttle:v1'])->group(function () {
    // Public, cacheable reads.
    Route::middleware('api.cache')->group(function () {
        Route::get('/islands', [V1\IslandController::class, 'index']);
        Route::get('/islands/{slug}', [V1\IslandController::class, 'show']);
        Route::get('/islands/{slug}/similar', [V1\IslandController::class, 'similar']);
        Route::get('/islands/{slug}/availability', [V1\IslandController::class, 'availability']);
        Route::get('/countries', [V1\CatalogController::class, 'countries']);
        Route::get('/hosts', [V1\CatalogController::class, 'hosts']);
        Route::get('/hosts/{id}', [V1\CatalogController::class, 'host'])->whereNumber('id');
        Route::get('/pages/{slug}', [V1\CatalogController::class, 'page']);
        Route::get('/guides', [V1\CatalogController::class, 'guides']);
        Route::get('/guides/{slug}', [V1\CatalogController::class, 'guide']);
        Route::get('/settings/public', [V1\CatalogController::class, 'settings']);
    });

    Route::post('/islands/{slug}/enquiries', [V1\EnquiryController::class, 'store'])->middleware('throttle:10,1');

    // Authentication.
    Route::prefix('auth')->group(function () {
        Route::post('/register', [V1\AuthController::class, 'register'])->middleware('throttle:10,1');
        Route::post('/login', [V1\AuthController::class, 'login'])->middleware('throttle:login');
        Route::post('/forgot-password', [V1\AuthController::class, 'forgot'])->middleware('throttle:5,1');
        Route::post('/reset-password', [V1\AuthController::class, 'reset'])->middleware('throttle:5,1');
        Route::post('/social', [V1\AuthController::class, 'social'])->middleware('throttle:10,1');
        Route::post('/logout', [V1\AuthController::class, 'logout'])->middleware('auth:sanctum');
    });

    // Signed-in users.
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [V1\MeController::class, 'show']);
        Route::put('/me', [V1\MeController::class, 'update']);
        Route::get('/me/export', [V1\MeController::class, 'export']);
        Route::delete('/me', [V1\MeController::class, 'destroy'])->middleware('throttle:5,1');

        Route::get('/favourites', [V1\AccountController::class, 'favourites']);
        Route::put('/favourites/{slug}', [V1\AccountController::class, 'addFavourite']);
        Route::delete('/favourites/{slug}', [V1\AccountController::class, 'removeFavourite']);
        Route::get('/saved-searches', [V1\AccountController::class, 'savedSearches']);
        Route::post('/saved-searches', [V1\AccountController::class, 'storeSavedSearch']);
        Route::delete('/saved-searches/{id}', [V1\AccountController::class, 'destroySavedSearch'])->whereNumber('id');
        Route::get('/my/enquiries', [V1\AccountController::class, 'enquiries']);
        Route::get('/my/reviews', [V1\AccountController::class, 'reviews']);
        Route::post('/islands/{slug}/reviews', [V1\AccountController::class, 'storeReview']);

        // Approved hosts.
        Route::middleware('host')->prefix('host')->group(function () {
            Route::get('/islands', [V1\Host\IslandController::class, 'index']);
            Route::post('/islands', [V1\Host\IslandController::class, 'store']);
            Route::get('/islands/{island}', [V1\Host\IslandController::class, 'show']);
            Route::put('/islands/{island}', [V1\Host\IslandController::class, 'update']);
            Route::delete('/islands/{island}', [V1\Host\IslandController::class, 'destroy']);
            Route::post('/islands/{island}/submit', [V1\Host\IslandController::class, 'submit']);
            Route::post('/islands/{island}/status', [V1\Host\IslandController::class, 'status']);
            Route::post('/islands/{island}/media', [V1\Host\MediaController::class, 'store']);
            Route::delete('/islands/{island}/media/{media}', [V1\Host\MediaController::class, 'destroy']);
            Route::get('/islands/{island}/availability', [V1\Host\AvailabilityController::class, 'index']);
            Route::post('/islands/{island}/availability', [V1\Host\AvailabilityController::class, 'store']);
            Route::delete('/islands/{island}/availability/{block}', [V1\Host\AvailabilityController::class, 'destroy']);
            Route::get('/enquiries', [V1\Host\EnquiryController::class, 'index']);
            Route::patch('/enquiries/{enquiry}', [V1\Host\EnquiryController::class, 'update']);
            Route::get('/stats', V1\Host\StatsController::class);
        });

        // Admins.
        Route::middleware('role:super_admin|admin')->prefix('admin')->group(function () {
            Route::get('/islands', [V1\Admin\ModerationController::class, 'islands']);
            Route::post('/islands/{island}/approve', [V1\Admin\ModerationController::class, 'approveIsland']);
            Route::post('/islands/{island}/reject', [V1\Admin\ModerationController::class, 'rejectIsland']);
            Route::get('/hosts', [V1\Admin\ModerationController::class, 'hosts']);
            Route::post('/hosts/{host}/approve', [V1\Admin\ModerationController::class, 'approveHost']);
            Route::post('/hosts/{host}/reject', [V1\Admin\ModerationController::class, 'rejectHost']);
            Route::get('/users', [V1\Admin\UserController::class, 'index']);
            Route::get('/users/{user}', [V1\Admin\UserController::class, 'show']);
            Route::get('/pages', [V1\Admin\ContentController::class, 'pages']);
            Route::post('/pages', [V1\Admin\ContentController::class, 'storePage']);
            Route::put('/pages/{page}', [V1\Admin\ContentController::class, 'updatePage']);
            Route::delete('/pages/{page}', [V1\Admin\ContentController::class, 'destroyPage']);
            Route::get('/banners', [V1\Admin\ContentController::class, 'banners']);
            Route::post('/banners', [V1\Admin\ContentController::class, 'storeBanner']);
            Route::put('/banners/{banner}', [V1\Admin\ContentController::class, 'updateBanner']);
            Route::delete('/banners/{banner}', [V1\Admin\ContentController::class, 'destroyBanner']);
            Route::get('/settings', [V1\Admin\ContentController::class, 'settings']);
            Route::put('/settings', [V1\Admin\ContentController::class, 'updateSettings']);
        });
    });
});
