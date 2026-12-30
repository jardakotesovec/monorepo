<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Models\UserComment;

/**
 * A comment as readers see it. ModeratedCommentResource has the rest.
 *
 * @mixin UserComment
 */
final class UserCommentResource extends Resource
{
    protected array $abilities = ['delete', 'report'];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'publicationId' => $this->publication_id,
            'text' => $this->comment_text,
            'createdAt' => $this->created_at->toIso8601String(),
            'status' => $this->enum($this->status()),
            'isMine' => $this->user_id === $request->user()?->id,
            'author' => [
                'name' => $this->user->name(),
                'initials' => $this->user->initials(),
                'affiliation' => $this->user->affiliation,
                'orcid' => $this->user->orcid,
                'isOrcidVerified' => (bool) $this->user->is_orcid_verified,
            ],
            ...$this->can(),
        ];
    }
}
