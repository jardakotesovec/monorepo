<?php

namespace App\Http\Resources;

use App\Access\SubmissionPermission;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * From ParticipantCandidates.
 *
 * @mixin User
 */
final class ParticipantCandidateResource extends Resource
{
    public function toArray(Request $request): array
    {
        /** @var Submission $submission */
        $submission = $request->route('submission');

        return [
            'id' => $this->id,
            'name' => $this->resource->name(),
            'username' => $this->username,
            'affiliation' => $this->affiliation,
            'interests' => $this->interests,
            'activeAssignments' => (int) $this->resource->getAttribute('active_assignments'),
            // Then they would learn who wrote it. Null if the user must not know who reviews.
            'reviewsAnonymously' => $request->user()->accessTo($submission)->has(SubmissionPermission::ViewReviewerIdentity)
                ? (bool) $this->resource->getAttribute('reviews_anonymously')
                : null,
        ];
    }
}
