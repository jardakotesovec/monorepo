<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\AssignableEditorResource;
use App\Models\Journal;
use App\Models\UserGroupMembership;
use App\Queries\AssignableEditors;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** The people to choose from for `editors` of a section or category. */
final class AssignableEditorController
{
    public function __invoke(Journal $journal, AssignableEditors $editors): AnonymousResourceCollection
    {
        return AssignableEditorResource::collection($editors->of($journal)->get()
            ->unique(fn (UserGroupMembership $role) => "$role->user_id-$role->user_group_id")
            ->sortBy(fn (UserGroupMembership $role) => [$role->userGroup->role_id->value, mb_strtolower($role->user->name())])
            ->values());
    }
}
