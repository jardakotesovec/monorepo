<?php

namespace Pkp\Core\Tasks;

use Illuminate\Support\Collection;
use Pkp\Core\Access\SubmissionAccess;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Mail\Placeholders;
use Pkp\Core\Mail\Submissions\TaskNotice;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\User;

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
        $values = new TaskNotice($task)->sentBy($writer)->to($readers->all())->preview($task->submission->context->primary_locale);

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
