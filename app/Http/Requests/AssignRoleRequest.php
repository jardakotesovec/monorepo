<?php

namespace App\Http\Requests;

use App\Models\UserGroup;
use App\Support\CurrentJournal;
use Illuminate\Validation\Rule;

final class AssignRoleRequest extends ApiRequest
{
    public function rules(CurrentJournal $journal): array
    {
        return [
            'userGroupId' => ['required', 'integer', Rule::exists(UserGroup::class, 'user_group_id')->where('context_id', $journal->id())],
            'startDate' => ['nullable', 'date_format:Y-m-d'],
            'endDate' => ['nullable', 'date_format:Y-m-d', 'after:today', 'after:startDate'],
            'isOnMasthead' => ['nullable', 'boolean'],
        ];
    }
}
