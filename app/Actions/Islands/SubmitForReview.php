<?php

namespace App\Actions\Islands;

use App\Models\Island;
use App\Models\User;
use App\Notifications\ListingSubmitted;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Sends a finished draft to the moderators.
 *
 * Interface: `($island) -> Island` (status becomes "pending"), or throws:
 *   IllegalStatusChange  the listing is not a draft or a rejected listing;
 *   IslandNotReady       something is missing (carries the list, in plain words).
 * Hidden inside: the readiness check, giving a placeholder URL a real slug from the title, and emailing the admins.
 * The host wizard and the host API share it, so both enforce the same rules.
 */
class SubmitForReview
{
    public function __construct(private IslandReadiness $readiness) {}

    public function __invoke(Island $island): Island
    {
        if (! in_array($island->status, ['draft', 'rejected'], true)) {
            throw new IllegalStatusChange('Only drafts and rejected listings can be submitted.');
        }

        if ($problems = ($this->readiness)($island->load('media'))) {
            throw new IslandNotReady($problems);
        }

        if (Str::startsWith($island->slug, 'untitled-island-')) {
            $island->slug = Str::slug($island->getTranslation('title', 'en')).'-'.Str::lower(Str::random(5));
        }
        $island->status = 'pending';
        $island->save();

        $admins = User::role(['super_admin', 'admin', 'moderator'])->get();
        if ($admins->isNotEmpty()) {
            Notification::send($admins, new ListingSubmitted($island));
        }

        return $island;
    }
}
