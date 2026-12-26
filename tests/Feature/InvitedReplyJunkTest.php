<?php

use App\Actions\Mail\BrokerMail;
use App\Models\MailMessage;
use App\Models\OutreachLead;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    OutreachLead::create(['kind' => 'lawyer', 'name' => 'Wrobel & Co.', 'domain' => 'lawfirm.test', 'website' => 'https://lawfirm.test/', 'email' => 'info@lawfirm.test', 'status' => 'contacted', 'contacted_at' => now()]);
    $this->scammy = 'We offer SEO services and guest post backlinks for your website.';
    $this->receive = fn (string $from, string $body, string $id) => app(BrokerMail::class)->receive($id, $from, 'Someone', 'Re: Working together', $body, now());
});

it('never files a reply from a firm we invited as junk, even from another address at the firm or after earlier junk', function () {
    expect(($this->receive)('info@lawfirm.test', $this->scammy, '<a@x>')->is_spam)->toBeFalse()
        ->and(($this->receive)('ryan@lawfirm.test', $this->scammy, '<b@x>')->is_spam)->toBeFalse();

    MailMessage::where('email', 'ryan@lawfirm.test')->update(['is_spam' => true]);
    expect(($this->receive)('ryan@lawfirm.test', 'Yes', '<c@x>')->is_spam)->toBeFalse();
});

it('keeps a reply that quotes our invitation out of junk, and still junks strangers', function () {
    $quoted = $this->scammy."\n> ".url('/outreach/no-thanks/1').'?signature=abc';
    expect(($this->receive)('owner@freemail.test', $quoted, '<d@x>')->is_spam)->toBeFalse()
        ->and(($this->receive)('seo@agency.test', $this->scammy, '<e@x>')->is_spam)->toBeTrue();
});
