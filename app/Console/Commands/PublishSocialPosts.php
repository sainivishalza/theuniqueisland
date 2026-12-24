<?php

namespace App\Console\Commands;

use App\Models\SocialPost;
use App\Settings\MetaSettings;
use App\Support\Channels\Meta;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Publishes the posts the owner approved and scheduled, once their time has come, and renews the Meta sign-in when it gets old. */
class PublishSocialPosts extends Command
{
    protected $signature = 'social:publish';

    protected $description = 'Publish approved, scheduled Facebook and Instagram posts whose time has come';

    public function handle(Meta $meta, MetaSettings $settings): int
    {
        if (! $settings->enabled) {
            return self::SUCCESS;
        }
        $expires = $settings->user_token_expires_at ? Carbon::parse($settings->user_token_expires_at) : null;
        if ($expires && $expires->lt(now()->addDays(20))) {
            $meta->refresh();
        }
        $posted = 0;
        $due = SocialPost::where('status', 'scheduled')->whereNotNull('approved_by')->where('scheduled_at', '<=', now())->oldest('scheduled_at')->limit(5)->get();
        foreach ($due as $post) {
            try {
                $meta->publish($post);
                $posted++;
            } catch (\Throwable $e) {
                $post->update(['status' => 'failed', 'error' => Str::limit($e->getMessage(), 290)]);
            }
        }
        $this->info("{$posted} post(s) published.");

        return self::SUCCESS;
    }
}
