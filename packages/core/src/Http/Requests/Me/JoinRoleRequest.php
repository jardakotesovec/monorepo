<?php

namespace Pkp\Core\Http\Requests\Me;

use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Support\CurrentContext;

final class JoinRoleRequest extends ApiRequest
{
    public function rules(CurrentContext $context): array
    {
        return ['userGroupId' => ['bail', 'required', 'integer', Rule::in(
            // Only those that the context lets people take on their own.
            UserGroup::query()->openToEverybody()->where('context_id', $context->id())
                ->pluck('user_group_id'),
        )]];
    }
}
