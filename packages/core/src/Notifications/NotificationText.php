<?php

namespace Pkp\Core\Notifications;

use Illuminate\Support\Str;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\Note;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\UserComment;
use Pkp\Core\Models\UserCommentReport;
use Pkp\Core\Models\UserNotification;
use Pkp\Core\Support\Html;

/**
 * What a notification says, in the language of the reader. Plain text. The
 * notification has to be loaded by NotificationList.
 */
final readonly class NotificationText
{
    private const int MAX_LENGTH = 200;

    public function __construct(private UserNotification $notification) {}

    public function text(): string
    {
        if (filled($this->notification->contents)) {
            return Html::text($this->notification->contents);
        }

        $owner = $this->notification->owner;

        return __($this->notification->type->message(), [
            'title' => $this->title() ?? '',
            'stage' => __('workflow.review.externalReview'),
            'round' => $owner instanceof ReviewRound ? $owner->round : '',
            ...($owner instanceof EditorialTask ? $this->discussion($owner) : []),
        ]);
    }

    /** The name of the thing it is about, mostly the title of a submission. */
    public function title(): ?string
    {
        $owner = $this->notification->owner;

        return match (true) {
            $owner instanceof Publication => $this->titleOf($owner),
            $owner instanceof Announcement => $owner->title->best(),
            $owner instanceof UserComment => $this->excerpt($owner->comment_text),
            $owner instanceof UserCommentReport => $this->excerpt($owner->note),
            default => $this->titleOf($this->submission()?->currentPublication),
        };
    }

    public function submissionId(): ?int
    {
        $owner = $this->notification->owner;

        return $owner instanceof Publication ? $owner->submission_id : $this->submission()?->id;
    }

    private function submission(): ?Submission
    {
        $owner = $this->notification->owner;

        return $owner instanceof Submission
            ? $owner
            : ($owner?->relationLoaded('submission') ? $owner->getRelation('submission') : null);
    }

    /** @return array<string, string> */
    private function discussion(EditorialTask $task): array
    {
        /** @var Note|null $note */
        $note = $this->notification->type === NotificationType::TaskActivity ? $task->latestNote : $task->headnote;
        $name = $note?->user?->name() ?? __('mailable.system');

        return [
            'creatorName' => $name,
            'responderName' => $name,
            'noteTitle' => Str::limit($task->title, self::MAX_LENGTH),
            'noteContents' => $this->excerpt($note?->contents),
        ];
    }

    private function titleOf(?Publication $publication): ?string
    {
        $locale = $publication?->title->bestLocale();

        return $locale === null ? null : Html::text("{$publication->prefix->in($locale)} {$publication->title->in($locale)}");
    }

    private function excerpt(?string $html): string
    {
        return Str::limit(Html::text($html), self::MAX_LENGTH);
    }
}
