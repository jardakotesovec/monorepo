<?php

namespace App\Http\Requests\Me;

use App\Http\Requests\ApiRequest;
use App\Models\UserGroup;
use App\Support\CurrentJournal;
use Illuminate\Validation\Rule;

final class JoinRoleRequest extends ApiRequest
{
    public function rules(CurrentJournal $journal): array
    {
        return ['userGroupId' => ['bail', 'required', 'integer', Rule::in(
            // Only those that the journal lets people take on their own.
            UserGroup::query()->openToEverybody()->where('context_id', $journal->id())
                ->pluck('user_group_id'),
        )]];
    }
}
