<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Pkp\Core\Actions\Accounts\ChangeStatus;
use Pkp\Core\Actions\Accounts\CreateAccount;
use Pkp\Core\Actions\Accounts\MergeUsers;
use Pkp\Core\Actions\Accounts\SetRoles;
use Pkp\Core\Actions\Accounts\UpdateAccount;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Auth\Impersonation;
use Pkp\Core\Auth\StartPage;
use Pkp\Core\Http\Requests\DisableUserRequest;
use Pkp\Core\Http\Requests\EditorialNotesRequest;
use Pkp\Core\Http\Requests\ListUsersRequest;
use Pkp\Core\Http\Requests\MergeUserRequest;
use Pkp\Core\Http\Requests\MessageUserRequest;
use Pkp\Core\Http\Requests\SaveUserRequest;
use Pkp\Core\Http\Resources\UserResource;
use Pkp\Core\Mail\News\MessageToUser;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Support\Html;

/** People with a role in the context, now or in the past. */
final class UserController
{
    /** Search looks for every word in names, affiliation, interests and roles, for managers also in email addresses. */
    public function index(ListUsersRequest $request, Context $context): AnonymousResourceCollection
    {
        return UserResource::collection($request->list($context)->paginate($request->perPage()))
            ->additional(['meta' => ['can' => ['create' => $request->user()->can('create', [User::class, $context])]]]);
    }

    public function store(SaveUserRequest $request, Context $context, CreateAccount $create): JsonResponse
    {
        $user = $create->handle(
            [...$request->changes(), 'password' => $request->validated('password')],
            $context,
            $context->userGroups()->findMany($request->userGroupIds()),
            $request->user(),
            // The only way to get in without a password.
            $request->boolean('notify') || $request->validated('password') === null,
            mastheadIds: $request->mastheadUserGroupIds(),
        );

        return $this->describe($user)->response()->setStatusCode(201);
    }

    public function show(Context $context, User $user): UserResource
    {
        return $this->describe($user);
    }

    public function update(SaveUserRequest $request, Context $context, User $user, UpdateAccount $update, SetRoles $setRoles): UserResource
    {
        DB::transaction(function () use ($request, $context, $user, $update, $setRoles) {
            $update->handle($user, $request->changes(), $request->validated('password'));

            if ($request->userGroupIds() !== null) {
                $setRoles->handle($user, $context, $request->userGroupIds(), $request->mastheadUserGroupIds());
            }
        });

        return $this->describe($user);
    }

    public function disable(DisableUserRequest $request, Context $context, User $user, ChangeStatus $status): UserResource
    {
        $status->disable($user, $request->validated('reason'));

        return $this->describe($user);
    }

    public function enable(Context $context, User $user, ChangeStatus $status): UserResource
    {
        $status->enable($user);

        return $this->describe($user);
    }

    /** Puts everything of this account under another one, and deletes this one. */
    public function merge(MergeUserRequest $request, Context $context, User $user, MergeUsers $merge): UserResource
    {
        $merge->handle($user, $request->into());

        return $this->describe($request->into()->fresh());
    }

    /** An email to one person. */
    public function message(MessageUserRequest $request, Context $context, User $user): Response
    {
        Mail::to($user)->send(new MessageToUser($context)
            ->sentBy($request->user())
            ->written($request->validated('message.subject'), $request->validated('message.body')));

        return response()->noContent();
    }

    /** Work as this user until DELETE me/impersonation. */
    public function impersonate(Request $request, Context $context, User $user, Impersonation $impersonation, Audit $audit): JsonResponse
    {
        $answer = Gate::inspect('impersonate', $user);

        // A token has no session in which this could begin.
        if (! $request->hasSession() || ! auth('web')->check() || $answer->denied()) {
            $audit->record(AuditEvent::ImpersonationDenied, ['targetUserId' => $user->id]);
            abort(403, $answer->message() ?? __('grid.user.cannotAdminister'));
        }

        $impersonation->start($request->user(), $user);
        $audit->record(AuditEvent::ImpersonationStarted, ['targetUserId' => $user->id]);

        return response()->json(['data' => ['url' => StartPage::of($user, $context)]]);
    }

    public function updateEditorialNotes(EditorialNotesRequest $request, Context $context, User $user): UserResource
    {
        $user->update(['gossip' => Html::clean($request->validated('editorialNotes')) ?: null]);

        return $this->describe($user);
    }

    private function describe(User $user): UserResource
    {
        return new UserResource($user->load(['memberships.userGroup', 'termRows']));
    }
}
