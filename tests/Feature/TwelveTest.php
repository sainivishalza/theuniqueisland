<?php

use App\Models\CallbackRequest;
use App\Models\Deal;
use App\Models\Host;
use App\Models\Island;
use App\Models\MailMessage;
use App\Support\DescriptionTranslator;
use App\Support\Duplicates;
use App\Support\Slots;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    config(['mail.default' => 'array']);
    Storage::fake('local');
});

it('offers each call time once', function () {
    $slot = array_key_first(Slots::open());
    CallbackRequest::create(['name' => 'A', 'email' => 'a@example.test', 'phone' => '123456789', 'topic' => 'buying', 'slot' => $slot]);
    expect(array_keys(Slots::open()))->not->toContain($slot);
});

it('keeps a buyer checklist and takes their files into the inbox, only through the signed link', function () {
    $deal = Deal::create(['buyer_name' => 'Sam', 'buyer_email' => 'sam@example.test', 'stage' => 'lead', 'currency' => 'USD']);
    $link = fn (string $name) => URL::temporarySignedRoute($name, now()->addDay(), ['deal' => $deal->id]);

    $this->post('/deal/'.$deal->id.'/upload')->assertForbidden();
    $this->post($link('deal.checklist'), ['done' => ['id', 'funds']])->assertRedirect();
    $this->post($link('deal.upload'), ['files' => [UploadedFile::fake()->create('id.pdf', 30, 'application/pdf')]])->assertRedirect();
    $this->post($link('deal.upload'), ['files' => [UploadedFile::fake()->create('x.php', 1, 'text/x-php')]])->assertSessionHasErrors();
    expect($deal->fresh()->checklist)->toBe(['id', 'funds'])->and(MailMessage::sole()->attachments[0]['name'])->toBe('id.pdf');
});

it('stores a drawn signature with the accepted agreement', function () {
    $broker = Host::factory()->create(['commission_percent' => 5, 'rent_commission_percent' => 10]);
    $image = imagecreatetruecolor(60, 20);
    ob_start();
    imagepng($image);
    $png = 'data:image/png;base64,'.base64_encode(ob_get_clean());

    $this->post(URL::temporarySignedRoute('broker.accept', now()->addDay(), ['host' => $broker->id]), ['name' => 'Jane', 'agree' => '1', 'drawing' => $png])->assertRedirect();
    Storage::disk('local')->assertExists($broker->fresh()->agreement_signature);
});

it('translates missing languages without touching existing text', function () {
    $island = Island::factory()->create(['status' => 'live']);
    $island->setTranslation('description', 'es', 'Texto escrito a mano')->save();
    expect(DescriptionTranslator::fillMissing())->toBe(1)->and($island->fresh()->getTranslation('description', 'es'))->toBe('Texto escrito a mano')
        ->and($island->fresh()->getTranslation('description', 'fr'))->toContain('île privée');
});

it('finds duplicates and serves country price pages only when something matches', function () {
    $a = Island::factory()->create(['status' => 'live', 'country_code' => 'PH', 'title' => ['en' => 'Coral Island'], 'listing_type' => 'sale', 'sale_price' => 90000, 'sale_currency' => 'USD', 'lat' => 10.1, 'lng' => 120.1]);
    $b = Island::factory()->create(['status' => 'draft', 'country_code' => 'PH', 'title' => ['en' => 'Coral Cay'], 'lat' => 11.5, 'lng' => 121.5]);
    expect(Duplicates::ids())->toContain($a->id, $b->id);

    $this->get('/countries/ph/under/100000')->assertOk()->assertSee('Coral Island');
    $this->get('/countries/fj/under/100000')->assertNotFound();
});

it('serves a language by its address', function () {
    $this->get('/faq?lang=es')->assertOk()->assertSee('lang="es"', false)->assertSee('rel="canonical" href="'.url('/faq').'?lang=es"', false);
});

it('sends the weekly summary', function () {
    $this->artisan('summary:weekly')->expectsOutput('Sent.')->assertSuccessful();
});
