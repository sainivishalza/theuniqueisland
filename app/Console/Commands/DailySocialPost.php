<?php

namespace App\Console\Commands;

use App\Actions\Social\DraftSocialPost;
use App\Models\Island;
use App\Models\SocialPost;
use App\Models\User;
use App\Settings\IntegrationSettings;
use App\Settings\MetaSettings;
use App\Settings\PanelSettings;
use App\Support\Channels\ChannelRefused;
use Illuminate\Console\Command;

/** When the owner switches it on: one listing a day goes into the posting queue, the longest-unposted first. */
class DailySocialPost extends Command
{
    protected $signature = 'social:daily';

    protected $description = 'Schedule one island post a day on the connected channels (off until switched on)';

    public function handle(PanelSettings $panels, MetaSettings $meta, IntegrationSettings $integrations, DraftSocialPost $draft): int
    {
        if (! $panels->daily_social_post) {
            return self::SUCCESS;
        }
        $channels = array_merge($meta->enabled ? ['facebook', 'instagram'] : [], $integrations->pinterest_posts ? ['pinterest'] : []);
        if ($channels === [] || SocialPost::whereNotNull('approved_by')->whereDate('created_at', today())->where('error', null)->whereIn('status', ['scheduled', 'published'])->exists()) {
            return self::SUCCESS;
        }
        $island = Island::live()->where('is_private', false)->whereHas('media', fn ($q) => $q->where('collection_name', 'photos'))
            ->orderBy(SocialPost::selectRaw('max(created_at)')->whereColumn('island_id', 'islands.id'))->orderByDesc('published_at')->first();
        if (! $island) {
            return self::SUCCESS;
        }
        $owner = User::role('super_admin')->value('id');
        foreach ($channels as $channel) {
            try {
                // The switch is the owner's approval for this daily post.
                $draft($island, $channel)->update(['status' => 'scheduled', 'scheduled_at' => now(), 'approved_by' => $owner]);
            } catch (ChannelRefused $e) {
                $this->warn($channel.': '.$e->getMessage());
            }
        }

        return self::SUCCESS;
    }
}
