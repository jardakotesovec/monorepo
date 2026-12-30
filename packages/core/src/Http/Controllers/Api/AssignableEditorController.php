<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Pkp\Core\Http\Resources\AssignableEditorResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\UserGroupMembership;
use Pkp\Core\Queries\AssignableEditors;

/** The people to choose from for `editors` of a section or category. */
final class AssignableEditorController
{
    public function __invoke(Context $context, AssignableEditors $editors): AnonymousResourceCollection
    {
        return AssignableEditorResource::collection($editors->of($context)->get()
            ->unique(fn (UserGroupMembership $role) => "$role->user_id-$role->user_group_id")
            ->sortBy(fn (UserGroupMembership $role) => [$role->userGroup->role_id->value, mb_strtolower($role->user->name())])
            ->values());
    }
}
