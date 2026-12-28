<?php

namespace App\Http\Resources;

use App\Models\UserCommentReport;
use Illuminate\Http\Request;

/** @mixin UserCommentReport */
final class UserCommentReportResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'note' => $this->note,
            'createdAt' => $this->created_at->toIso8601String(),
            'user' => [
                'id' => $this->user_id,
                'name' => $this->user->name(),
                'affiliation' => $this->user->affiliation,
                'orcid' => $this->user->orcid,
                'isOrcidVerified' => (bool) $this->user->is_orcid_verified,
            ],
        ];
    }
}
