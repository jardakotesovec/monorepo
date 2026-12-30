<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Models\UserComment;

/**
 * A comment as moderators see it.
 *
 * @mixin UserComment
 */
final class ModeratedCommentResource extends Resource
{
    protected array $abilities = ['update', 'delete'];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'text' => $this->comment_text,
            'createdAt' => $this->created_at->toIso8601String(),
            'status' => $this->enum($this->status()),
            /** @var int */
            'reportCount' => $this->reports_count,
            'approvedAt' => $this->approved_at?->toIso8601String(),
            'moderatorName' => $this->resource->getRelation('moderator')?->name(),
            'author' => [
                'id' => $this->user_id,
                'name' => $this->user->name(),
                'initials' => $this->user->initials(),
                'affiliation' => $this->user->affiliation,
                'orcid' => $this->user->orcid,
                'isOrcidVerified' => (bool) $this->user->is_orcid_verified,
            ],
            'publication' => [
                'id' => $this->publication_id,
                'submissionId' => $this->publication->submission_id,
                'title' => $this->publication->fullTitle(),
                'authorsShort' => $this->publication->authorsShort(),
            ],
            ...$this->can(),
        ];
    }
}
