<?php

use App\Actions\Mail\BrokerMail;
use App\Actions\Mail\ImportBrokers;
use App\Models\Deal;
use App\Models\Host;
use App\Models\Island;
use App\Models\MailMessage;
use App\Models\User;
use App\Settings\PanelSettings;
use App\Settings\SiteSettings;
use App\Support\Invoice;
use Database\Seeders\CountrySeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed([RolesSeeder::class, CountrySeeder::class]);
    config(['mail.default' => 'array']);
    $user = User::factory()->create(['name' => 'Jane', 'email' => 'jane@example.test']);
    $this->broker = Host::factory()->create(['user_id' => $user->id, 'is_broker' => true]);
    $this->island = Island::factory()->create(['host_id' => $this->broker->id, 'status' => 'live']);
});

it('imports brokers once and skips bad rows', function () {
    $file = tempnam(sys_get_temp_dir(), 'csv');
    file_put_contents($file, "name,email,company,language\nAna,ana@example.test,Ana Islands,es\nBad,nope,x,\nJane,jane@example.test,dup,\n");
    expect(app(ImportBrokers::class)($file))->toBe([1, 2])->and(Host::where('language', 'es')->sole()->display_name)->toBe('Ana Islands');
    unlink($file);
});

it("writes in the broker's language and stops after a bounce", function () {
    $this->broker->update(['language' => 'es']);
    $mail = app(BrokerMail::class);
    expect($mail->sendTemplate($this->broker, app(SiteSettings::class)->mail_templates[0]))->toBeTrue()->and(MailMessage::sole()->subject)->toStartWith('Sus anuncios');

    $mail->receive('<b@x>', 'mailer-daemon@host.test', null, 'Undelivered', 'Could not deliver to jane@example.test', now());
    expect($this->broker->fresh()->email_bounced_at)->not->toBeNull()->and($mail->sendTemplate($this->broker->fresh(), app(SiteSettings::class)->mail_templates[0]))->toBeFalse();
});

it('reports to agreed brokers monthly and hides listings left unconfirmed for 90 days', function () {
    $panels = app(PanelSettings::class);
    $panels->broker_report_days = 30;
    $panels->save();
    $this->broker->update(['permission_status' => 'agreed', 'permission_at' => now()->subDays(40)]);
    $this->artisan('brokers:chase');
    $this->artisan('brokers:chase');
    expect(MailMessage::where('subject', 'Your listings in the last 30 days')->count())->toBe(1)->and($this->island->fresh()->status)->toBe('live');

    $this->travel(91)->days();
    $this->artisan('brokers:chase');
    expect($this->island->fresh()->status)->toBe('paused');
});

it('shows a buyer their stage only through the signed link', function () {
    $deal = Deal::create(['island_id' => $this->island->id, 'host_id' => $this->broker->id, 'buyer_name' => 'Sam Buyer', 'buyer_email' => 'sam@example.test', 'stage' => 'offer', 'currency' => 'USD', 'sale_value' => 100000, 'commission_percent' => 5]);
    $this->get('/deal/'.$deal->id)->assertForbidden();
    $this->get(URL::temporarySignedRoute('deal.status', now()->addDay(), ['deal' => $deal->id]))->assertOk()->assertSee('Sam Buyer')->assertSee('(now)')->assertDontSee('100,000')->assertSee('noindex');
    expect(Invoice::pdf($deal))->toStartWith('%PDF');
});
