<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CompareController;
use App\Http\Controllers\Web\CurrencyController;
use App\Http\Controllers\Web\EnquiryController;
use App\Http\Controllers\Web\FavouriteController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\HostController;
use App\Http\Controllers\Web\IslandController;
use App\Http\Controllers\Web\PageController;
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

Route::get('/faq', [PageController::class, 'faq'])->name('faq');
Route::get('/{page}', [PageController::class, 'show'])->whereIn('page', PageController::STATIC)->name('page');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/account/favourites', [FavouriteController::class, 'index'])->name('favourites.index');
    Route::post('/island/{island:slug}/favourite', [FavouriteController::class, 'toggle'])->name('favourites.toggle');
});
