<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Socialite\Facades\Socialite;
use PragmaRX\Google2FA\Google2FA;

uses(RefreshDatabase::class);

it('asks for the two-factor code before giving an API token', function () {
    $secret = app(Google2FA::class)->generateSecretKey();
    $user = User::factory()->create(['password' => 'correct-horse-battery']);
    $user->forceFill(['app_authentication_secret' => $secret])->save();
    $login = ['email' => $user->email, 'password' => 'correct-horse-battery'];

    $this->postJson('/api/v1/auth/login', $login)->assertStatus(422);
    $this->postJson('/api/v1/auth/login', $login + ['code' => '000000x'])->assertStatus(422);
    expect($user->tokens()->count())->toBe(0);

    $this->postJson('/api/v1/auth/login', $login + ['code' => app(Google2FA::class)->getCurrentOtp($secret)])->assertOk()->assertJsonStructure(['token']);
});

it('refuses a Google token that was issued to another app', function () {
    config(['services.google.client_id' => 'this-site']);
    Http::fake(['oauth2.googleapis.com/*' => Http::response(['aud' => 'another-app', 'email_verified' => 'true'])]);
    Socialite::shouldReceive('driver')->never();
    $victim = User::factory()->create();

    $this->postJson('/api/v1/auth/social', ['provider' => 'google', 'access_token' => 'stolen'])->assertStatus(422);
    expect($victim->tokens()->count())->toBe(0);
});
