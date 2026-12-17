<?php

namespace App\Actions\Account;

use App\Models\User;

/**
 * Right of access and portability: everything the site holds about one person, as plain data.
 * Never includes other people's data, password hashes or tokens. The website downloads it as a file, the API returns it as JSON.
 */
class ExportAccountData
{
    /** @return array<string, mixed> */
    public function __invoke(User $user): array
    {
        return [
            'exported_at' => now()->toIso8601String(),
            'profile' => $user->only(['name', 'email', 'phone', 'country', 'locale', 'currency', 'created_at']),
            'favourites' => $user->favourites()->get()->map(fn ($i) => ['slug' => $i->slug, 'title' => $i->getTranslation('title', 'en')])->values()->all(),
            'saved_searches' => $user->savedSearches()->get(['name', 'filters', 'email_alerts', 'created_at'])->all(),
            'enquiries' => $user->enquiries()->with('island')->get()->map(fn ($e) => $e->only(['type', 'name', 'email', 'phone', 'message', 'check_in', 'check_out', 'guests', 'status', 'created_at']) + ['island' => $e->island?->slug])->all(),
            'reviews' => $user->reviews()->with('island')->get()->map(fn ($r) => $r->only(['rating', 'body', 'status', 'created_at']) + ['island' => $r->island?->slug])->all(),
            'host' => $user->host?->only(['display_name', 'company', 'licence_no', 'bio', 'status', 'plan', 'created_at']),
            'islands' => $user->host?->islands()->get()->map(fn ($i) => ['slug' => $i->slug, 'title' => $i->getTranslation('title', 'en'), 'status' => $i->status])->all() ?? [],
        ];
    }
}
