<?php

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('adds country guides as unpublished drafts with a warning and sources', function () {
    $drafts = Page::where('slug', 'like', 'buying-an-island-in-%')->whereIn('slug', ['buying-an-island-in-australia', 'buying-an-island-in-brazil', 'buying-an-island-in-norway', 'buying-an-island-in-greece'])->get();

    expect($drafts)->toHaveCount(4)->and($drafts->where('is_published', true))->toBeEmpty();
    foreach ($drafts as $draft) {
        expect(json_encode($draft->blocks))->toContain('not legal advice')->toContain('Sources');
        $this->get('/guides/'.$draft->slug)->assertNotFound();
    }
});
