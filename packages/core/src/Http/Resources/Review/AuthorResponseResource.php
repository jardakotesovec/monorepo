<?php

namespace Pkp\Core\Http\Resources\Review;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ReviewRoundAuthorResponse;
use Pkp\Core\Models\User;
use Pkp\Core\Review\AuthorResponseRules;

/**
 * What the authors answer to the reviews of a round.
 *
 * @mixin ReviewRoundAuthorResponse
 */
final class AuthorResponseResource extends Resource
{
    /** What has to be loaded. */
    public const array RELATIONS = ['reviewRound.submission', 'contributors', 'user'];

    public function toArray(Request $request): array
    {
        $managed = Gate::allows('manageAuthorResponse', $this->reviewRound);

        return [
            'id' => $this->id,
            'reviewRoundId' => $this->review_round_id,
            'text' => $this->text,
            'contributors' => $this->contributors->map(fn (Contributor $contributor) => ['id' => $contributor->id, 'name' => $contributor->name()]),
            'submittedBy' => $this->user->name(),
            'submittedById' => $this->user_id,
            'submittedAt' => $this->created_at?->toIso8601String(),
            'isConfirmed' => $this->resource->isConfirmed(),
            'confirmedAt' => $this->date_confirmed?->toIso8601String(),
            // Which editors have worked on it, and whether readers will see it, is only for the editors.
            ...($managed ? [
                'confirmedBy' => $this->resource->isConfirmed() ? User::find($this->confirmation_changed_by_user_id)?->name() : null,
                'lastModifiedBy' => User::find($this->last_modified_by_id)?->name(),
                'isPublicWhenConfirmed' => AuthorResponseRules::isPublicWhenConfirmed($this->reviewRound),
            ] : []),
            'can' => [
                'update' => $managed,
                'delete' => $managed,
                'confirm' => $managed && ! $this->resource->isConfirmed(),
                'revertConfirmation' => $managed && $this->resource->isConfirmed(),
            ],
        ];
    }
}
