<?php

namespace App\Actions\Islands;

use App\Models\Island;
use App\Models\User;
use App\Notifications\ListingSubmitted;
use Illuminate\Support\Facades\Notification;

/**
 * Applies an owner's edit to an island and decides whether it needs a fresh review.
 *
 * Interface: `(island, attributes) -> Island`. After the call, `$island->status === 'pending'` means the edit took a published listing back
 * to review (and the admins were told). Hidden inside: which fields are ownership-critical.
 *
 * Rule: price, description, amenities and similar edits are applied to a live listing immediately. Changing what the listing CLAIMS about the
 * land (who owns it, how, where it is, how big, whether it is for sale or rent) unpublishes it until an admin approves again, because buyers
 * rely on those facts and they are what scammers change after approval. Drafts and rejected listings are never affected.
 */
class UpdateIslandDetails
{
    /** Fields whose change sends a live or paused listing back to review. */
    public const OWNERSHIP_CRITICAL = ['ownership_type', 'lease_years', 'country_code', 'lat', 'lng', 'area_ha', 'listing_type'];

    /** @param array<string, mixed> $attributes */
    public function __invoke(Island $island, array $attributes): Island
    {
        $island->fill($attributes);

        $critical = $this->changedCriticalFields($island);
        $published = in_array($island->getOriginal('status'), ['live', 'paused'], true);

        if ($published && $critical !== []) {
            $island->status = 'pending';
            $island->rejection_reason = null;
        }

        $sentBack = $island->isDirty('status') && $island->status === 'pending';
        $island->save();

        if ($sentBack) {
            $admins = User::role(['super_admin', 'admin', 'moderator'])->get();
            if ($admins->isNotEmpty()) {
                Notification::send($admins, new ListingSubmitted($island, 'changed: '.implode(', ', $critical)));
            }
        }

        return $island;
    }

    /** @return array<int, string> */
    private function changedCriticalFields(Island $island): array
    {
        return array_values(array_filter(self::OWNERSHIP_CRITICAL, function (string $field) use ($island) {
            if (! $island->isDirty($field)) {
                return false;
            }

            // Compare normalised values so 12 vs "12.00" or 10.5 vs "10.5000000" is not a change.
            return $this->normalise($island->getOriginal($field)) !== $this->normalise($island->getAttribute($field));
        }));
    }

    private function normalise(mixed $value): string
    {
        return is_numeric($value) ? (string) round((float) $value, 4) : (string) $value;
    }
}
