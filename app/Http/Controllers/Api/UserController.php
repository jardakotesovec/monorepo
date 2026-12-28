<?php

namespace App\Http\Controllers\Api;

use App\Actions\Accounts\ChangeStatus;
use App\Actions\Accounts\CreateAccount;
use App\Actions\Accounts\MergeUsers;
use App\Actions\Accounts\SetRoles;
use App\Actions\Accounts\UpdateAccount;
use App\Auth\Audit;
use App\Auth\AuditEvent;
use App\Auth\Impersonation;
use App\Auth\StartPage;
use App\Http\Requests\DisableUserRequest;
use App\Http\Requests\EditorialNotesRequest;
use App\Http\Requests\ListUsersRequest;
use App\Http\Requests\MergeUserRequest;
use App\Http\Requests\MessageUserRequest;
use App\Http\Requests\SaveUserRequest;
use App\Http\Resources\UserResource;
use App\Mail\News\MessageToUser;
use App\Models\Journal;
use App\Models\User;
use App\Support\Html;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;

/** People with a role in the journal, now or in the past. */
final class UserController
{
    /** Search looks for every word in names, affiliation, interests and roles, for managers also in email addresses. */
    public function index(ListUsersRequest $request, Journal $journal): AnonymousResourceCollection
    {
        return UserResource::collection($request->list($journal)->paginate($request->perPage()))
            ->additional(['meta' => ['can' => ['create' => $request->user()->can('create', [User::class, $journal])]]]);
    }

    public function store(SaveUserRequest $request, Journal $journal, CreateAccount $create): JsonResponse
    {
        $user = $create->handle(
            [...$request->changes(), 'password' => $request->validated('password')],
            $journal,
            $journal->userGroups()->findMany($request->userGroupIds()),
            $request->user(),
            // The only way to get in without a password.
            $request->boolean('notify') || $request->validated('password') === null,
            mastheadIds: $request->mastheadUserGroupIds(),
        );

        return $this->describe($user)->response()->setStatusCode(201);
    }

    public function show(Journal $journal, User $user): UserResource
    {
        return $this->describe($user);
    }

    public function update(SaveUserRequest $request, Journal $journal, User $user, UpdateAccount $update, SetRoles $setRoles): UserResource
    {
        DB::transaction(function () use ($request, $journal, $user, $update, $setRoles) {
            $update->handle($user, $request->changes(), $request->validated('password'));

            if ($request->userGroupIds() !== null) {
                $setRoles->handle($user, $journal, $request->userGroupIds(), $request->mastheadUserGroupIds());
            }
        });

        return $this->describe($user);
    }

    public function disable(DisableUserRequest $request, Journal $journal, User $user, ChangeStatus $status): UserResource
    {
        $status->disable($user, $request->validated('reason'));

        return $this->describe($user);
    }

    public function enable(Journal $journal, User $user, ChangeStatus $status): UserResource
    {
        $status->enable($user);

        return $this->describe($user);
    }

    /** Puts everything of this account under another one, and deletes this one. */
    public function merge(MergeUserRequest $request, Journal $journal, User $user, MergeUsers $merge): UserResource
    {
        $merge->handle($user, $request->into());

        return $this->describe($request->into()->fresh());
    }

    /** An email to one person. */
    public function message(MessageUserRequest $request, Journal $journal, User $user): Response
    {
        Mail::to($user)->send(new MessageToUser($journal)
            ->sentBy($request->user())
            ->written($request->validated('message.subject'), $request->validated('message.body')));

        return response()->noContent();
    }

    /** Work as this user until DELETE me/impersonation. */
    public function impersonate(Request $request, Journal $journal, User $user, Impersonation $impersonation, Audit $audit): JsonResponse
    {
        $answer = Gate::inspect('impersonate', $user);

        // A token has no session in which this could begin.
        if (! $request->hasSession() || ! auth('web')->check() || $answer->denied()) {
            $audit->record(AuditEvent::ImpersonationDenied, ['targetUserId' => $user->id]);
            abort(403, $answer->message() ?? __('grid.user.cannotAdminister'));
        }

        $impersonation->start($request->user(), $user);
        $audit->record(AuditEvent::ImpersonationStarted, ['targetUserId' => $user->id]);

        return response()->json(['data' => ['url' => StartPage::of($user, $journal)]]);
    }

    public function updateEditorialNotes(EditorialNotesRequest $request, Journal $journal, User $user): UserResource
    {
        $user->update(['gossip' => Html::clean($request->validated('editorialNotes')) ?: null]);

        return $this->describe($user);
    }

    private function describe(User $user): UserResource
    {
        return new UserResource($user->load(['memberships.userGroup', 'termRows']));
    }
}
