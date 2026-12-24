<?php

use App\Models\Host;
use App\Models\Island;
use App\Models\IslandQuestion;
use App\Models\Shortlist;
use App\Models\User;
use App\Notifications\QuestionAsked;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->seed([RolesSeeder::class, CountrySeeder::class]));

function interactionHost(): Host
{
    $host = Host::factory()->create(['status' => 'approved']);
    $host->user->assignRole('host');

    return $host;
}

// ---------- public Q&A ----------

it('keeps a question private until the host answers it, then shows both on the island page', function () {
    Notification::fake();
    $host = interactionHost();
    $island = Island::factory()->create(['host_id' => $host->id, 'status' => 'live']);

    $this->post(route('islands.questions.store', $island->slug), ['question' => 'Is there fresh water on the island?', 'asker_name' => 'Maria'])->assertRedirect()->assertSessionHas('status');
    $question = IslandQuestion::firstOrFail();
    expect($question->status)->toBe('pending');
    Notification::assertSentTo($host->user, QuestionAsked::class);
    $this->get('/island/'.$island->slug)->assertDontSee('Is there fresh water on the island?')->assertSee('No questions yet');

    $this->actingAs($host->user)->get(route('host.questions'))->assertSee('Is there fresh water on the island?')->assertSee('Waiting for your answer');
    $this->actingAs($host->user)->post(route('host.questions.answer', $question), ['answer' => 'Yes, a well and rain tanks.'])->assertRedirect();

    // The answer waits for our team's approval before anyone sees it.
    expect($question->fresh()->status)->toBe('review');
    auth()->logout();
    $this->get('/island/'.$island->slug)->assertDontSee('Yes, a well and rain tanks.');
    $question->fresh()->update(['status' => 'published']);
    $this->get('/island/'.$island->slug)->assertSee('Is there fresh water on the island?')->assertSee('Yes, a well and rain tanks.')->assertSee('Answered by the host');
});

it('hides questions with links or scam wording without telling the asker, and never bothers the host', function () {
    Notification::fake();
    $host = interactionHost();
    $island = Island::factory()->create(['host_id' => $host->id, 'status' => 'live']);

    foreach (['Check my site https://spam.test for deals please', 'Can I pay by Western Union and bitcoin today?'] as $text) {
        $this->post(route('islands.questions.store', $island->slug), ['question' => $text])->assertRedirect()->assertSessionHas('status');
    }

    expect(IslandQuestion::where('status', 'hidden')->count())->toBe(2);
    Notification::assertNothingSent();
    $this->actingAs($host->user)->get(route('host.questions'))->assertDontSee('spam.test')->assertDontSee('Western Union');
    $this->post(route('islands.questions.store', $island->slug), ['question' => 'short'])->assertSessionHasErrors('question');
});

it('lets only the owning host answer or remove a question, and a removed question disappears', function () {
    $host = interactionHost();
    $other = interactionHost();
    $island = Island::factory()->create(['host_id' => $host->id, 'status' => 'live']);
    $question = IslandQuestion::create(['island_id' => $island->id, 'question' => 'How many bedrooms are there?', 'status' => 'published', 'answer' => 'Four.', 'answered_at' => now()]);

    $this->actingAs($other->user)->post(route('host.questions.answer', $question), ['answer' => 'Hijacked'])->assertNotFound();
    $this->actingAs($other->user)->delete(route('host.questions.hide', $question))->assertNotFound();
    expect($question->fresh()->answer)->toBe('Four.');

    $this->get('/island/'.$island->slug)->assertSee('How many bedrooms are there?');
    $this->actingAs($host->user)->delete(route('host.questions.hide', $question))->assertRedirect();
    $this->get('/island/'.$island->slug)->assertDontSee('How many bedrooms are there?');
});

// ---------- shortlist ----------

it('shares a comparison by a short link that holds only island names, for up to four islands', function () {
    $islands = Island::factory()->count(5)->create(['status' => 'live']);
    $draft = Island::factory()->create(['status' => 'draft']);
    $slugs = $islands->pluck('slug')->push($draft->slug)->push('does-not-exist')->all();

    $response = $this->post(route('shortlist.store'), ['i' => $slugs]);
    $shortlist = Shortlist::firstOrFail();

    $response->assertRedirect(route('shortlist.show', $shortlist->code));
    expect($shortlist->slugs)->toHaveCount(4)->not->toContain($draft->slug)->not->toContain('does-not-exist')->and($shortlist->code)->toMatch('/^[a-z0-9]{10}$/');

    $page = $this->get(route('shortlist.show', $shortlist->code))->assertOk()->assertSee('Shared shortlist')->assertSee('independent lawyer')->assertDontSee('Get a link to share');
    expect($page->headers->get('X-Robots-Tag'))->toBe('noindex, nofollow');

    $this->get('/shortlist/zzzzzzzzzz')->assertNotFound();
    $this->post(route('shortlist.store'), ['i' => ['nothing-here']])->assertStatus(422);
    $this->get('/compare?i[]='.$islands[0]->slug)->assertSee('Get a link to share this comparison');
});

it('deletes shared links after a year', function () {
    $old = Shortlist::create(['code' => 'oldoldold1', 'slugs' => ['a']]);
    $old->forceFill(['created_at' => now()->subYear()->subDay()])->save();
    $new = Shortlist::create(['code' => 'newnewnew1', 'slugs' => ['a']]);

    $this->artisan('data:prune')->expectsOutputToContain('1 old shared shortlists')->assertSuccessful();

    expect(Shortlist::pluck('code')->all())->toBe(['newnewnew1']);
});

// ---------- referral ----------

it('notes which host sent a new applicant and counts it on their dashboard', function () {
    $referrer = interactionHost();
    $code = $referrer->user->referralCode();
    expect($code)->toMatch('/^[a-z0-9]{8}$/')->and($referrer->user->referralCode())->toBe($code); // stable

    $newcomer = User::factory()->create();
    $this->actingAs($newcomer)->get(route('host.become', ['ref' => $code]))->assertOk();
    $this->actingAs($newcomer)->post(route('host.apply'), ['display_name' => 'New Host', 'bio' => str_repeat('Island owner with years of experience. ', 2), 'id_document' => UploadedFile::fake()->create('id.pdf', 20, 'application/pdf')])->assertRedirect();

    expect($newcomer->fresh()->host->referred_by)->toBe($referrer->user_id);
    $this->actingAs($referrer->user)->get(route('host.dashboard'))->assertSee(route('host.become', ['ref' => $code]))->assertSee('1 so far, 0 approved');

    $newcomer->fresh()->host->update(['status' => 'approved']);
    $this->actingAs($referrer->user)->get(route('host.dashboard'))->assertSee('1 so far, 1 approved');
});

it('ignores a made-up or own referral code', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('host.become', ['ref' => 'nonsense1']))->assertOk();
    $this->actingAs($user)->get(route('host.become', ['ref' => '<script>']))->assertOk();
    $this->actingAs($user)->post(route('host.apply'), ['display_name' => 'Solo', 'bio' => str_repeat('Island owner with years of experience. ', 2), 'id_document' => UploadedFile::fake()->create('id.pdf', 20, 'application/pdf')])->assertRedirect();
    expect($user->fresh()->host->referred_by)->toBeNull();

    $self = User::factory()->create();
    $this->actingAs($self)->get(route('host.become', ['ref' => $self->referralCode()]));
    $this->actingAs($self)->post(route('host.apply'), ['display_name' => 'Self', 'bio' => str_repeat('Island owner with years of experience. ', 2), 'id_document' => UploadedFile::fake()->create('id.pdf', 20, 'application/pdf')]);
    expect($self->fresh()->host->referred_by)->toBeNull();
});

// ---------- host bulk import ----------

it('imports a host file as drafts of their own account, checks first, and limits the size', function () {
    $host = interactionHost();
    $csv = "title,country_code,listing_type,region,lat,lng,area_ha,island_type,ownership_type,sale_price,sale_currency,rent_price_night,rent_currency,description,source_url\n"
        .'"Coral Key",PH,sale,Palawan,10.5123,119.2051,12.5,ocean,torrens_title,450000,USD,,,"A quiet key with a reef.",'."\n"
        .'"Blue Lagoon Cay",FJ,rent,Yasawa,-17.0210,177.3310,3,atoll,leasehold,,,900,USD,,'."\n";
    $file = fn () => UploadedFile::fake()->createWithContent('islands.csv', $csv);

    $this->actingAs($host->user)->get(route('host.import'))->assertOk()->assertSee('Import many islands');
    $this->actingAs($host->user)->get(route('host.import.template'))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=utf-8')->assertSee('title,country_code');

    $this->actingAs($host->user)->post(route('host.import.store'), ['file' => $file(), 'check_only' => '1'])->assertOk()->assertSee('Rows that would be imported')->assertSee('2');
    expect(Island::where('host_id', $host->id)->count())->toBe(0);

    $this->actingAs($host->user)->post(route('host.import.store'), ['file' => $file()])->assertOk()->assertSee('Created');
    $islands = Island::where('host_id', $host->id)->get();
    expect($islands)->toHaveCount(2)->and($islands->pluck('status')->unique()->all())->toBe(['draft']);

    $this->actingAs($host->user)->post(route('host.import.store'), ['file' => $file()])->assertSee('Duplicates skipped: 2');
    expect(Island::where('host_id', $host->id)->count())->toBe(2);

    $many = "title,country_code\n".collect(range(1, 51))->map(fn ($i) => "\"Island {$i}\",PH")->implode("\n")."\n";
    $this->actingAs($host->user)->post(route('host.import.store'), ['file' => UploadedFile::fake()->createWithContent('big.csv', $many)])->assertSessionHasErrors('file');
    $this->actingAs($host->user)->post(route('host.import.store'), ['file' => UploadedFile::fake()->create('virus.exe', 10)])->assertSessionHasErrors('file');
    expect(Island::where('host_id', $host->id)->count())->toBe(2);

    $this->actingAs(User::factory()->create())->get(route('host.import'))->assertRedirect(); // not a host
});
