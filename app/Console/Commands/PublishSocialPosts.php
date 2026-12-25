<?php

namespace App\Console\Commands;

use App\Models\SocialPost;
use App\Settings\MetaSettings;
use App\Support\Channels\Meta;
use App\Support\SocialPublisher;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Publishes the posts the owner approved and scheduled, once their time has come, and renews the Meta sign-in when it gets old. */
class PublishSocialPosts extends Command
{
    protected $signature = 'social:publish';

    protected $description = 'Publish approved, scheduled social posts (Facebook, Instagram, Pinterest, LinkedIn) whose time has come';

    public function handle(Meta $meta, MetaSettings $settings, SocialPublisher $publisher): int
    {
        if ($settings->enabled) {
            $expires = $settings->user_token_expires_at ? Carbon::parse($settings->user_token_expires_at) : null;
            if ($expires && $expires->lt(now()->addDays(20))) {
                $meta->refresh();
            }
        }
        $posted = 0;
        $channels = array_merge($settings->enabled ? ['facebook', 'instagram'] : [], ['pinterest', 'linkedin']);
        $due = SocialPost::where('status', 'scheduled')->whereNotNull('approved_by')->whereIn('channel', $channels)->where('scheduled_at', '<=', now())->oldest('scheduled_at')->limit(5)->get();
        foreach ($due as $post) {
            try {
                $publisher->publish($post);
                $posted++;
            } catch (\Throwable $e) {
                $post->update(['status' => 'failed', 'error' => Str::limit($e->getMessage(), 290)]);
            }
        }
        $this->info("{$posted} post(s) published.");

        return self::SUCCESS;
    }
}
