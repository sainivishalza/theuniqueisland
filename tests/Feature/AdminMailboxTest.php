<?php

use App\Actions\Mail\BrokerMail;
use App\Models\AgentDraft;
use App\Models\User;
use App\Notifications\DealNeedsYou;
use App\Settings\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['mail.default' => 'array', 'agent.alert_email' => null]);
    $site = app(SiteSettings::class);
    $site->contact_email = 'mailbox@example.test';
    $site->save();
    Role::findOrCreate('super_admin');
    $this->admin = User::factory()->create(['email' => 'login@example.test']);
    $this->admin->assignRole('super_admin');
});

function sentTo(): array
{
    return Mail::mailer('array')->getSymfonyTransport()->messages()->flatMap(fn ($m) => collect($m->getOriginalMessage()->getTo())->map->getAddress())->all();
}

it('sends everything for an admin, password reset included, to the site mailbox', function () {
    Password::sendResetLink(['email' => 'login@example.test']);
    Mail::raw('Hello', fn ($m) => $m->to('login@example.test')->subject('Notice'));

    expect(sentTo())->toBe(['mailbox@example.test', 'mailbox@example.test']);
});

it('leaves mail to buyers, hosts and brokers with them', function () {
    User::factory()->create(['email' => 'host@example.test']);
    Password::sendResetLink(['email' => 'host@example.test']);
    Mail::raw('Hello', fn ($m) => $m->to('buyer@example.test')->subject('Notice'));

    expect(sentTo())->toBe(['host@example.test', 'buyer@example.test']);
});

it('does not keep a reset link when our own mail is filed in the admin', function () {
    config(['mail.from.address' => 'mailbox@example.test']);
    $mail = app(BrokerMail::class)->receive('<x@y>', 'mailbox@example.test', 'The Unique Island', 'Reset password', 'Open https://example.test/reset-password/abc123?email=login%40example.test now', now());

    expect($mail->body)->toBe('Open [private link] now');
});

it('drops the mail quietly when its draft is gone before the queue runs', function () {
    config(['queue.default' => 'database']);
    $draft = AgentDraft::create(['source_type' => 'chat', 'source_id' => 1, 'status' => 'handoff', 'to_email' => 'a@example.test', 'incoming' => 'Hi', 'handoff_reason' => 'A lawyer.']);
    Notification::route('mail', 'mailbox@example.test')->notify(new DealNeedsYou($draft));
    $draft->delete();

    $this->artisan('queue:work', ['--stop-when-empty' => true]);

    expect(DB::table('jobs')->count())->toBe(0)->and(DB::table('failed_jobs')->count())->toBe(0);
});
