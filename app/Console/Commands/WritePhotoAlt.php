<?php

namespace App\Console\Commands;

use App\Support\Agent\AgentBrain;
use App\Support\Agent\AgentUnavailable;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class WritePhotoAlt extends Command
{
    protected $signature = 'photos:alt {--limit=20}';

    protected $description = 'Ask the AI to describe island photos that have no description yet';

    public function handle(AgentBrain $brain): int
    {
        if (! config('agent.enabled') || ! config('agent.photo_alt') || ! $brain->configured()) {
            return self::SUCCESS;
        }
        $photos = Media::where('collection_name', 'photos')->whereNull('custom_properties->alt')->latest('id')->limit((int) $this->option('limit'))->get();
        foreach ($photos as $photo) {
            try {
                $answer = $brain->answer('Describe the photo for someone who cannot see it, in under 15 words, only what is visible. Reply with one JSON object only: {"reply": "<description, or empty if you cannot see the photo>"}',
                    [['role' => 'user', 'content' => [['type' => 'text', 'text' => 'Describe this photo.'], ['type' => 'image_url', 'image_url' => ['url' => $photo->getFullUrl('thumb')]]]]]);
            } catch (AgentUnavailable) {
                break;
            }
            if (trim($answer->reply) !== '') {
                $photo->setCustomProperty('alt', Str::limit(strip_tags($answer->reply), 150, ''))->save();
            }
        }

        return self::SUCCESS;
    }
}
