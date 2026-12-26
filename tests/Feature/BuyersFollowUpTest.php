<?php

use App\Actions\Enquiries\SubmitEnquiry;
use App\Models\Island;
use App\Models\NewsletterCampaign;
use App\Notifications\EnquiryFollowUp;
use App\Settings\PanelSettings;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesSeeder::class);
    Mail::fake();
    Notification::fake();
    $this->island = Island::factory()->create(['status' => 'live', 'published_at' => now()]);
    $this->data = ['type' => 'buy', 'name' => 'Ana', 'email' => 'ana@buyer.test', 'message' => 'I am interested in it.', 'follow_up_consent' => true];
});

function switchOn(string $name): void
{
    $panels = app(PanelSettings::class);
    $panels->{$name} = true;
    $panels->save();
}

it('follows up once unless the person agreed to the series', function () {
    $enquiry = app(SubmitEnquiry::class)($this->island, $this->data);
    expect($enquiry->follow_up_series)->toBeFalsy();

    $this->travel(3)->days();
    $this->artisan('enquiries:follow-up');
    Notification::assertNothingSent();
});

it('follows up on day 2, 7 and 30 once each when agreed', function () {
    switchOn('follow_up_series');
    app(SubmitEnquiry::class)($this->island, $this->data);

    foreach ([3, 5, 24] as $days) {
        $this->travel($days)->days();
        $this->artisan('enquiries:follow-up');
        $this->artisan('enquiries:follow-up');
    }

    Notification::assertSentOnDemandTimes(EnquiryFollowUp::class, 3);
});

it('drafts the weekly newsletter only when switched on', function () {
    $this->artisan('newsletter:draft-weekly');
    expect(NewsletterCampaign::count())->toBe(0);

    switchOn('weekly_newsletter_draft');
    $this->artisan('newsletter:draft-weekly');
    $this->artisan('newsletter:draft-weekly');
    expect(NewsletterCampaign::count())->toBe(1);
});
