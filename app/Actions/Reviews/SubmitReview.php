<?php

namespace App\Actions\Reviews;

use App\Models\Island;
use App\Models\Review;
use App\Models\User;

/**
 * The rules for reviewing an island, in one place (the website, the API and the island page all used to repeat them).
 *
 * Interface: `eligibility(island, user)` answers "may this person review?" without side effects (use it to show or hide the form);
 * calling the action creates a *pending* review or throws ReviewNotAllowed. A guest may review once, and only after the host marked
 * one of their enquiries about this island as completed.
 */
class SubmitReview
{
    public function eligibility(Island $island, User $user): ReviewEligibility
    {
        $completed = $island->enquiries()->where('status', 'completed')
            ->where(fn ($q) => $q->where('user_id', $user->id)->orWhere('email', $user->email))->exists();

        if (! $completed) {
            return ReviewEligibility::NotEligible;
        }

        return $island->reviews()->where('user_id', $user->id)->exists() ? ReviewEligibility::AlreadyReviewed : ReviewEligibility::Allowed;
    }

    /** @param array{rating: int, body?: ?string} $data */
    public function __invoke(Island $island, User $user, array $data): Review
    {
        $this->eligibility($island, $user)->orFail();

        return $island->reviews()->create($data + ['user_id' => $user->id, 'status' => 'pending']);
    }
}
