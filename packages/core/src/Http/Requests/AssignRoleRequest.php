<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Validation\Rule;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Support\CurrentContext;

final class AssignRoleRequest extends ApiRequest
{
    public function rules(CurrentContext $context): array
    {
        return [
            'userGroupId' => ['required', 'integer', Rule::exists(UserGroup::class, 'user_group_id')->where('context_id', $context->id())],
            'startDate' => ['nullable', 'date_format:Y-m-d'],
            'endDate' => ['nullable', 'date_format:Y-m-d', 'after:today', 'after:startDate'],
            'isOnMasthead' => ['nullable', 'boolean'],
        ];
    }
}
