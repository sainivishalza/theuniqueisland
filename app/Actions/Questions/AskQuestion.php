<?php

namespace App\Actions\Questions;

use App\Models\Island;
use App\Models\IslandQuestion;
use App\Notifications\QuestionAsked;
use App\Support\EnquiryScreening;

/**
 * A visitor asks a public question about an island, or a general buying question. It stays private until it is answered, and with approval on
 * (the default) until our team approves the answer: nothing a stranger types is shown by itself.
 *
 * Interface: `(island, question, ?name) -> IslandQuestion`. Messages the scam screen catches, or that contain a link, are stored as `hidden`
 * (the host is not bothered and nothing is shown), and the visitor still sees the normal thank-you so spammers learn nothing.
 */
class AskQuestion
{
    public function __construct(private EnquiryScreening $screening) {}

    public function __invoke(?Island $island, string $question, ?string $name = null): IslandQuestion
    {
        $suspicious = $this->screening->flagged($question) || preg_match('#https?://|www\.#i', $question) === 1;

        // A general buying question has no island: our team (or the agent, for our team to approve) answers it.
        $asked = IslandQuestion::create(['island_id' => $island?->id, 'question' => trim($question), 'asker_name' => $name ? trim($name) : null, 'status' => $suspicious ? 'hidden' : 'pending']);

        if (! $suspicious && $island) {
            $island->host?->user?->notify(new QuestionAsked($asked));
        }

        return $asked;
    }
}
