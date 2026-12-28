<?php

namespace App\Tasks;

use App\Access\SubmissionAccess;
use App\Access\SubmissionPermission;
use App\Mail\Placeholders;
use App\Mail\Submissions\TaskNotice;
use App\Models\EditorialTask;
use App\Models\User;
use Illuminate\Support\Collection;

/** The first message of a task or discussion, which can come from a template with placeholders. */
final class TaskText
{
    /**
     * Placeholders are filled for the system and for editors who know the
     * authors: a reviewer could otherwise ask with {$authors} who wrote. The name of the
     * reader stays open as long as there is none.
     *
     * @param  User|null  $writer  null if it is the system
     * @param  Collection<int, User>  $people  who take part, by id
     */
    public static function fill(string $text, EditorialTask $task, ?User $writer, Collection $people): string
    {
        if (! str_contains($text, '{$') || ($writer !== null && ! self::isTrusted($writer->accessTo($task->submission)))) {
            return $text;
        }

        $readers = $people->except(array_filter([$writer?->id]));
        $values = new TaskNotice($task)->sentBy($writer)->to($readers->all())->preview($task->submission->journal->primary_locale);

        if ($readers->isEmpty()) {
            unset($values['recipientName'], $values['recipientUsername']);
        }

        return Placeholders::ofHtml($values)->fill($text);
    }

    private static function isTrusted(SubmissionAccess $access): bool
    {
        return $access->isEditorial() && $access->has(SubmissionPermission::ViewAuthorIdentity);
    }
}
