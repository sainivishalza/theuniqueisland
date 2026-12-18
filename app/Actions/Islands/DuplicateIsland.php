<?php

namespace App\Actions\Islands;

use App\Models\Island;

/**
 * Starts a new listing from an existing one (same host, place, prices, details), as a DRAFT.
 * Copies facts only: no photos, documents, reviews, enquiries, views or dates, and it is never marked as demo or featured.
 */
class DuplicateIsland
{
    public function __invoke(Island $island): Island
    {
        $copy = $island->replicate([
            'slug', 'status', 'is_featured', 'is_verified', 'verification', 'verified_at', 'documents_expire_on', 'asset_source', 'permission_date', 'tour_mode', 'story_enabled', 'story_scenes', 'site_visited_on', 'documents_reminder_sent_at', 'is_demo', 'views', 'published_at', 'expires_at', 'expiry_warned_at', 'source_url',
        ]);

        $copy->slug = null; // regenerated from the title by the model
        $copy->setTranslation('title', 'en', $island->getTranslation('title', 'en').' (copy)');
        $copy->status = 'draft';
        $copy->save();

        return $copy->refresh(); // pick up the database defaults (false, 0) for the fields we left out
    }
}
