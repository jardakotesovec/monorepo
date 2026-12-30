<?php

namespace Pkp\Core\Tasks;

use Closure;
use Illuminate\Support\Collection;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\TaskLogEvent;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\User;
use Pkp\Core\Support\Localized;

/** Writes what happens to a task or discussion. */
final readonly class TaskHistory
{
    public function __construct(private ActivityLog $log) {}

    /** @param array<string, mixed> $data fields of EventLogEntry */
    public function record(EditorialTask $task, TaskLogEvent $event, ?User $actor, array $data = []): void
    {
        $this->log->record($task, $event, $actor, [
            'submission_id' => $task->assoc_id,
            'task_type' => $task->type,
            'username' => $actor->username ?? __('mailable.system'),
            'user_group_name' => $actor ? $this->describe($task, collect([$actor]), fn (User $user, string $roles) => $roles) : null,
            ...$data,
        ]);
    }

    /** @param Collection<int, User> $users */
    public function recordPeople(EditorialTask $task, TaskLogEvent $event, ?User $actor, Collection $users): void
    {
        if ($users->isNotEmpty()) {
            $this->record($task, $event, $actor, [
                'task_participants_modified_user_ids' => $users->pluck('user_id')->values()->all(),
                'task_participants_modified_usernames' => $this->describe($task, $users, fn (User $user, string $roles) => $roles === '' ? $user->username : "$user->username ($roles)"),
            ]);
        }
    }

    /**
     * @param  Collection<int, User>  $users
     * @param  Closure(User, string): string  $write  gets the names of the roles
     * @return array<string, string> in every language the roles have a name in
     */
    private function describe(EditorialTask $task, Collection $users, Closure $write): array
    {
        $roles = $users->map(fn (User $user) => new TaskPeople($task->submission, $user)->rolesForHistory($task));
        $locales = $roles->flatten()->flatMap(fn (Localized $name) => array_keys($name->all()))->push(app()->getLocale())->unique();

        return $locales->mapWithKeys(fn (string $locale) => [
            $locale => $users->map(fn (User $user, int $key) => $write($user, implode(', ', array_map(
                fn (Localized $name) => (string) $name->best($locale),
                $roles[$key],
            ))))->implode(', '),
        ])->all();
    }
}
