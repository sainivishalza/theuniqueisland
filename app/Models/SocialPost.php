<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A post for the Facebook Page or Instagram. Only a person's Publish or Schedule ever sends it. */
class SocialPost extends Model
{
    public const CHANNELS = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'pinterest' => 'Pinterest', 'linkedin' => 'LinkedIn'];

    public const STATUSES = ['draft' => 'Draft', 'scheduled' => 'Scheduled', 'published' => 'Published', 'failed' => 'Failed', 'discarded' => 'Discarded'];

    protected $fillable = ['island_id', 'channel', 'caption', 'image_url', 'status', 'scheduled_at', 'published_at', 'external_id', 'error', 'approved_by'];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'published_at' => 'datetime'];
    }

    public function island(): BelongsTo
    {
        return $this->belongsTo(Island::class);
    }
}
