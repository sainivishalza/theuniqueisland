<?php

use App\Models\Island;
use App\Models\IslandQuestion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

it('clears the guest page cache when a question is answered or hidden', function () {
    $island = Island::factory()->create();
    $question = IslandQuestion::create(['island_id' => $island->id, 'question' => 'Is there fresh water here?']);
    $store = Cache::store(config('responsecache.cache.store'));

    foreach ([['status' => 'published', 'answer' => 'Rain water only.'], ['status' => 'hidden']] as $change) {
        $store->put('cached-page', 'old', 600);
        $question->update($change);

        expect($store->get('cached-page'))->toBeNull();
    }
});
