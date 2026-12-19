<?php

use App\Models\DocumentRequest;
use App\Models\Enquiry;
use App\Models\Host;
use App\Models\Island;
use App\Models\User;
use App\Support\PageCache;
use App\Support\Watermark;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

function onePagePdf(): string
{
    $pdf = new FPDF;
    $pdf->AddPage();
    $pdf->SetFont('Helvetica', '', 12);
    $pdf->Cell(40, 10, 'Land title');

    return $pdf->Output('S');
}

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    Http::fake(['power.larc.nasa.gov/*' => Http::response(['properties' => ['parameter' => [
        'T2M' => ['JAN' => 27.2], 'PRECTOTCORR' => ['JAN' => 2.0],
    ]]])]);
});

it('opens the ownership documents only to the person the host approved, and only for a while', function () {
    Storage::fake('local');
    $owner = User::factory()->create();
    $host = Host::factory()->create(['user_id' => $owner->id, 'status' => 'approved']);
    $island = Island::factory()->create(['status' => 'live', 'host_id' => $host->id]);
    $file = $island->addMedia(UploadedFile::fake()->createWithContent('title.pdf', onePagePdf()))->toMediaCollection('documents');
    $buyer = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($buyer)->post(route('documents.request', $island->slug))->assertRedirect(route('documents.index'));
    $request = DocumentRequest::sole();
    $url = route('documents.download', [$request, $file->id]);
    $this->actingAs($buyer)->get($url)->assertForbidden();
    $this->actingAs($buyer)->post(route('documents.decide', $request), ['decision' => 'approve'])->assertForbidden();

    $this->actingAs($owner)->post(route('documents.decide', $request), ['decision' => 'approve'])->assertSessionHasNoErrors();
    $this->actingAs($buyer)->get($url)->assertOk();
    $this->actingAs($other)->get($url)->assertForbidden();
    $this->actingAs($buyer)->get(route('documents.index'))->assertOk()->assertSee('title.pdf');

    $this->travel(DocumentRequest::DAYS + 1)->days();
    $this->actingAs($buyer)->get($url)->assertForbidden();
});

it('hides a private listing from everyone without its signed link', function () {
    $island = Island::factory()->create(['status' => 'live', 'is_private' => true]);

    $this->get(route('islands.show', $island->slug))->assertNotFound();
    expect(Island::live()->count())->toBe(0);
    $this->get(route('islands.private', $island))->assertForbidden();

    $this->get(URL::temporarySignedRoute('islands.private', now()->addDay(), ['island' => $island]))->assertRedirect(route('islands.show', $island->slug));
    $this->get(route('islands.show', $island->slug))->assertOk();
});

it('serves the brochure, weather and calculator, and the sold list only when something is sold', function () {
    $island = Island::factory()->create(['status' => 'live', 'lat' => 10, 'lng' => 120, 'rent_to_buy' => true]);

    $this->get(route('islands.brochure', $island->slug))->assertOk()->assertSee('Rent first, buy later');
    $this->get(route('islands.access', $island->slug))->assertOk()->assertSee('NASA POWER')->assertSee('62 mm');
    $this->get(route('yield'))->assertOk();
    $this->get(route('sold'))->assertNotFound();

    $island->update(['status' => 'sold', 'is_demo' => false]);
    PageCache::flush();
    $this->get(route('sold').'?v=2')->assertOk()->assertSee($island->getTranslation('title', 'en'));
});

it('records where an enquiry came from, what the renter wants arranged, and shows progress', function () {
    $island = Island::factory()->create(['status' => 'live']);
    $buyer = User::factory()->create(['email' => 'renter@example.test']);

    $this->actingAs($buyer)->get(route('islands.show', $island->slug).'?ref=autumn-mail')->assertOk()->assertSee('Ask to see the ownership documents');
    $this->actingAs($buyer)->post(route('enquiries.store', $island->slug), [
        'type' => 'buy', 'name' => 'Ann', 'email' => 'renter@example.test', 'message' => 'We would like to visit in spring.', 'needs' => ['chef', 'nonsense'],
    ])->assertSessionHasNoErrors();

    $enquiry = Enquiry::sole();
    expect($enquiry->ref)->toBe('autumn-mail')->and($enquiry->message)->toContain('Please help arrange: a chef.');
    $this->actingAs($buyer)->get(route('account.enquiries'))->assertOk()->assertSee('Host replied');
});

it('lets only the island host add a dated photo update', function () {
    Storage::fake('public');
    $owner = User::factory()->create();
    $owner->assignRole('host');
    $host = Host::factory()->create(['user_id' => $owner->id, 'status' => 'approved']);
    $island = Island::factory()->create(['status' => 'live', 'host_id' => $host->id]);
    $data = ['photo' => UploadedFile::fake()->image('now.jpg', 900, 600), 'note' => 'New dock finished'];

    $stranger = User::factory()->create();
    $stranger->assignRole('host');
    Host::factory()->create(['user_id' => $stranger->id, 'status' => 'approved']);
    $this->actingAs($stranger)->post(route('host.updates.store', $island), $data)->assertForbidden();
    $this->actingAs($owner)->post(route('host.updates.store', $island), $data)->assertSessionHasNoErrors();
    PageCache::flush();
    $this->get(route('islands.show', $island->slug))->assertOk()->assertSee('New dock finished');
});

it('gives a renter a trip sheet for their own request only', function () {
    $island = Island::factory()->create(['status' => 'live', 'boat_access' => 'By boat from the pier']);
    $renter = User::factory()->create();
    $enquiry = Enquiry::factory()->create(['island_id' => $island->id, 'user_id' => $renter->id, 'check_in' => now()->addMonth(), 'check_out' => now()->addMonth()->addDays(2)]);

    $this->actingAs($renter)->get(route('account.trip', $enquiry))->assertOk()->assertSee('Arrival')->assertSee('Departure')->assertSee('By boat from the pier')->assertSee('not a confirmed booking');
    $this->actingAs(User::factory()->create())->get(route('account.trip', $enquiry))->assertNotFound();
});

it('marks every shared copy, and holds back a file it cannot mark', function () {
    $mark = app(Watermark::class);
    $path = tempnam(sys_get_temp_dir(), 'doc');

    $original = imagecreatetruecolor(600, 400);
    imagefill($original, 0, 0, imagecolorallocate($original, 255, 255, 255));
    imagepng($original, $path);
    $copy = $mark->stamp($path, 'image/png', 'Shared with buyer@example.test');
    expect($copy['type'])->toBe('image/jpeg');
    $stamped = imagecreatefromstring($copy['body']);
    $marked = 0;
    for ($x = 0; $x < 600; $x += 2) {
        for ($y = 185; $y < 215; $y += 2) {
            $marked += ((imagecolorat($stamped, $x, $y) >> 8) & 255) < 200 ? 1 : 0;
        }
    }
    expect($marked)->toBeGreaterThan(20);

    file_put_contents($path, onePagePdf());
    expect($mark->stamp($path, 'application/pdf', 'Shared with buyer@example.test')['body'])->toStartWith('%PDF');

    file_put_contents($path, 'not a document at all');
    expect($mark->stamp($path, 'application/pdf', 'x'))->toBeNull()->and($mark->stamp($path, 'text/plain', 'x'))->toBeNull();
    unlink($path);
});
