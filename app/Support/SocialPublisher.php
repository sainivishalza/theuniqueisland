<?php

namespace App\Support;

use App\Support\Channels\ChannelRefused;
use App\Support\Agent\AgentLog;
use App\Models\SocialPost;
use App\Support\Channels\Meta;

/** Publishes one approved social post on its own channel: Facebook and Instagram through Meta, Pinterest and LinkedIn through their own keys. */
class SocialPublisher
{
    public function publish(SocialPost $post): void
    {
        if (! in_array($post->channel, ['pinterest', 'linkedin'], true)) {
            app(Meta::class)->publish($post);

            return;
        }
        $island = $post->island;
        if (! $island) {
            throw new ChannelRefused('This post has no island to link to.');
        }
        $problem = $post->channel === 'pinterest' ? app(Integrations::class)->pin($island, $post->caption) : app(Integrations::class)->linkedIn($island, $post->caption);
        if ($problem) {
            throw new ChannelRefused($problem);
        }
        $post->update(['status' => 'published', 'published_at' => now(), 'error' => null]);
        AgentLog::record('post_published', $post, ['channel' => $post->channel]);
    }
}
