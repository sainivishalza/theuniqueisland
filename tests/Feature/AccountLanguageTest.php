<?php

use App\Models\Enquiry;
use App\Models\Island;
use App\Models\User;
use App\Notifications\PostStayCheckIn;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

it('shows every account page in the chosen language', function () {
    $this->actingAs(User::factory()->create(['locale' => 'es']))->withSession(['locale' => 'es']);
    $this->get('/locale/es');

    foreach (['/account' => 'Sus islas, búsquedas', '/account/favourites' => 'Sus favoritos', '/account/searches' => 'Búsquedas guardadas', '/account/enquiries' => 'Mis consultas', '/account/profile' => 'Descargar mis datos'] as $url => $text) {
        $this->get($url)->assertOk()->assertSee($text);
    }
});

it('asks how a stay went once, only with consent', function () {
    Notification::fake();
    $island = Island::factory()->create(['status' => 'live']);
    Enquiry::factory()->create(['island_id' => $island->id, 'status' => 'completed', 'follow_up_consent' => true, 'check_out' => now()->subDays(3)]);
    Enquiry::factory()->create(['island_id' => $island->id, 'status' => 'completed', 'follow_up_consent' => false, 'check_out' => now()->subDays(3)]);

    $this->artisan('enquiries:follow-up');
    $this->artisan('enquiries:follow-up');

    Notification::assertSentTimes(PostStayCheckIn::class, 1);
});
