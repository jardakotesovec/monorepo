<?php

namespace Pkp\Core\Http\Resources\Review;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Files\ProfileImages;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Review\ReviewerCandidate;

/** @mixin ReviewerCandidate */
final class ReviewerCandidateResource extends Resource
{
    public function toArray(Request $request): array
    {
        $user = $this->user;
        $number = fn (string $name) => ($value = $user->getAttribute($name)) === null ? null : round((float) $value, 1);
        $count = fn (string $name) => (int) $user->getAttribute($name);
        $lastAssigned = $user->getAttribute('last_assigned');

        return [
            'id' => $user->id,
            'name' => $user->name(),
            ...Gate::allows('viewDetails', $user) ? ['email' => $user->email] : [],
            'givenName' => $user->given_name,
            'familyName' => $user->family_name,
            'affiliation' => $user->affiliation,
            'biography' => $user->biography,
            'orcid' => $user->orcid,
            'isOrcidVerified' => (bool) $user->is_orcid_verified,
            'interests' => $user->interests,
            'profileImageUrl' => app(ProfileImages::class)->url($user),
            ...Gate::allows('viewEditorialNotes', $user) ? ['editorialNotes' => $user->gossip] : [],
            'statistics' => [
                'activeReviews' => $count('active_reviews'),
                'completedReviews' => $count('completed_reviews'),
                'declinedReviews' => $count('declined_reviews'),
                'cancelledReviews' => $count('cancelled_reviews'),
                'averageDaysToComplete' => $number('average_days'),
                'averageRating' => $number('average_quality'),
                'lastAssignedAt' => $lastAssigned ? CarbonImmutable::parse($lastAssigned)->toIso8601String() : null,
            ],
            'isAssigned' => $this->isAssigned,
            'reviewedPreviousRound' => $this->reviewedPreviousRound,
            'knowsAuthors' => $this->knowsAuthors,
            'sharesAffiliation' => $this->sharesAffiliation,
        ];
    }
}
