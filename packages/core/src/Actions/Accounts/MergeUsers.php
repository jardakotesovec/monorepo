<?php

namespace Pkp\Core\Actions\Accounts;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Events\UsersMerged;
use Pkp\Core\Files\ProfileImages;
use Pkp\Core\Files\Uploads;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserComment;
use Pkp\Core\Models\UserGroupMembership;
use Pkp\Core\Support\AssocType;

/**
 * Puts everything a person did with one account under another one of theirs, and
 * deletes the first. The name, address and password of the second stay.
 */
final readonly class MergeUsers
{
    /** Columns that name a user, by table. */
    public const array MOVED = [
        'completed_payments' => ['user_id'],
        'edit_decisions' => ['editor_id'],
        'edit_tasks' => ['created_by', 'started_by'],
        'email_log' => ['sender_id'],
        'event_log' => ['user_id', 'impersonated_user_id'],
        'invitations' => ['inviter_id'],
        'notes' => ['user_id'],
        'notifications' => ['user_id'],
        'queued_payments' => ['user_id'],
        'review_assignments' => ['reviewer_id', 'last_modified_by_id'],
        'review_round_author_responses' => ['user_id'],
        'reviewer_suggestions' => ['suggesting_user_id', 'approver_id', 'reviewer_id'],
        'submission_comments' => ['author_id'],
        'submission_files' => ['uploader_user_id'],
        'tool_runs' => ['user_id'],
        'user_comment_reports' => ['user_id'],
        'user_comments' => ['user_id'],
    ];

    /** Tables where `user_id` appears once for each of these. */
    public const array MOVED_ONCE = [
        'edit_task_participants' => ['edit_task_id'],
        'email_log_users' => ['email_log_id'],
        'stage_assignments' => ['submission_id', 'user_group_id'],
        'subeditor_submission_group' => ['context_id', 'assoc_type', 'assoc_id', 'user_group_id'],
        'user_interests' => ['controlled_vocab_entry_id'],
    ];

    /** Goes with the account, because the other one has its own. */
    public const array DELETED = [
        'invitations.user_id', 'notification_subscription_settings.user_id', 'sessions.user_id', 'temporary_files.user_id', 'user_settings.user_id',
    ];

    public function __construct(
        private AccessResolver $access,
        private Audit $audit,
        private Uploads $uploads,
        private ProfileImages $images,
    ) {}

    public function handle(User $user, User $into): void
    {
        DB::transaction(function () use ($user, $into) {
            // Not every application takes payments.
            foreach (array_filter(self::MOVED, Schema::hasTable(...), ARRAY_FILTER_USE_KEY) as $table => $columns) {
                foreach ($columns as $column) {
                    DB::table($table)->where($column, $user->id)->update([$column => $into->id]);
                }
            }

            foreach (self::MOVED_ONCE as $table => $columns) {
                $this->moveOnce($table, $columns, $user, $into);
            }

            UserComment::query()->whereField('approved_by_user_id', $user->id)->get()
                ->each(fn (UserComment $comment) => $comment->forceFill(['approved_by_user_id' => $into->id])->save());
            $this->moveLogs($user, $into);
            $this->moveRoles($user, $into);

            UsersMerged::dispatch($user, $into);

            $user->temporaryFiles()->get()->each(fn (TemporaryFile $upload) => $this->uploads->delete($upload));
            $user->tokens()->delete();
            Password::deleteToken($user);
            $user->delete();
            $this->audit->record(AuditEvent::UsersMerged, ['targetUserId' => $into->id, 'mergedUserId' => $user->id]);
        });

        $this->images->delete($user);
        $this->access->forget();
    }

    /** @param list<string> $columns */
    private function moveOnce(string $table, array $columns, User $user, User $into): void
    {
        // MySQL reads from a table that it changes only through a table derived from it.
        $theirs = DB::table($table, 'original')->where('user_id', $into->id)->select($columns);

        DB::table($table)->where('user_id', $user->id)
            ->whereExists(fn (Builder $query) => $query->fromSub($theirs, 'theirs')->selectRaw('1')
                ->whereColumn(array_map(fn (string $column) => ["theirs.$column", '=', "$table.$column"], $columns)))
            ->delete();

        DB::table($table)->where('user_id', $user->id)->update(['user_id' => $into->id]);
    }

    /** Entries about the account itself. */
    private function moveLogs(User $user, User $into): void
    {
        foreach (['event_log', 'email_log', 'notes', 'notifications'] as $table) {
            DB::table($table)
                ->where('assoc_type', AssocType::of(User::class))
                ->where('assoc_id', $user->id)
                ->update(['assoc_id' => $into->id]);
        }
    }

    /** Past roles are history and all move. Nobody gets a role twice at the same time. */
    private function moveRoles(User $user, User $into): void
    {
        $theirs = $into->memberships()->notEnded()->get()->groupBy('user_group_id');

        $user->memberships()->notEnded()->get()
            ->filter(fn (UserGroupMembership $role) => $theirs->get($role->user_group_id, collect())
                ->contains(fn (UserGroupMembership $other) => $other->isActive() || ! $role->isActive()))
            ->each->delete();

        $user->memberships()->update(['user_id' => $into->id]);
    }
}
