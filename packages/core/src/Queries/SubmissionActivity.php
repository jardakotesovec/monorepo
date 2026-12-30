<?php

namespace Pkp\Core\Queries;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Activity\LoggedFiles;
use Pkp\Core\Activity\ReviewerAnonymity;
use Pkp\Core\Models\EmailLogEntry;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewComment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

/**
 * What happened to a submission, as one reader may see it: events, corrections
 * of reviews and emails.
 *
 * Somebody who may not know the reviewers gets their events without names,
 * nothing about corrections, and only the emails they sent or received.
 */
final readonly class SubmissionActivity
{
    private bool $knowsReviewers;

    public function __construct(private Submission $submission, private User $reader)
    {
        $this->knowsReviewers = $reader->accessTo($submission)->has(SubmissionPermission::ViewReviewerIdentity);
    }

    /** @return LengthAwarePaginator<int, EventLogEntry|EmailLogEntry> newest first */
    public function paginate(int $perPage): LengthAwarePaginator
    {
        $events = $this->events()->map(fn (Builder $query) => $query->toBase()->selectRaw("'event' as kind, log_id as id, date_logged as happened_at"));
        $emails = $this->emails()->toBase()->selectRaw("'email' as kind, log_id as id, date_sent as happened_at");

        $page = DB::query()
            ->fromSub($events->reduce(fn (QueryBuilder $union, QueryBuilder $query) => $union->unionAll($query), $emails), 'activity')
            ->orderByDesc('happened_at')
            ->orderByDesc('kind')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $ids = $page->getCollection()->groupBy('kind')->map->pluck('id');
        $found = [
            'event' => $this->readable(EventLogEntry::query()->findMany($ids->get('event', []))),
            // The list does not need the body, which can be long.
            'email' => EmailLogEntry::query()->with('sender')
                ->findMany($ids->get('email', []), ['log_id', 'sender_id', 'event_type', 'date_sent', 'date_failed', 'subject'])->keyBy('log_id'),
        ];

        return $page->through(fn (object $row) => $found[$row->kind][$row->id]);
    }

    /** @return Collection<int, EventLogEntry> what happened to one file, newest first */
    public function ofFile(SubmissionFile $file): Collection
    {
        return $this->readable($file->eventLog()->orderByDesc('log_id')->get())->values();
    }

    public function findEvent(int $id): ?EventLogEntry
    {
        $entry = EventLogEntry::query()
            ->where(fn (Builder $query) => $this->events()->each(fn (Builder $events) => $query->orWhereIn('log_id', $events->select('log_id'))))
            ->findMany([$id]);

        return $this->readable($entry)->first();
    }

    public function findEmail(int $id): ?EmailLogEntry
    {
        $email = $this->emails()->with('sender')->find($id);

        // Recipients do not see from the email who else got a blind copy, e.g. the reviewers.
        if ($email && ! $this->knowsReviewers && $email->sender_id !== $this->reader->id) {
            $email->bcc_recipients = null;
        }

        return $email;
    }

    /**
     * Corrections of reviews are stored with the review, or with the comment that was changed.
     *
     * @return Collection<int, Builder<EventLogEntry>>
     */
    private function events(): Collection
    {
        $about = fn (Model $owner, mixed $ids) => EventLogEntry::query()->without('settingRows')
            ->where('assoc_type', $owner->getMorphClass())
            ->whereIn('assoc_id', $ids);

        return collect([
            $about($this->submission, [$this->submission->id]),
            ...($this->knowsReviewers ? [
                $about(new ReviewAssignment, $this->submission->reviewAssignments()->select('review_id')),
                $about(new ReviewComment, ReviewComment::query()->where('submission_id', $this->submission->id)->select('comment_id')),
            ] : []),
        ]);
    }

    /** @return Builder<EmailLogEntry> */
    private function emails(): Builder
    {
        return EmailLogEntry::query()
            ->where('assoc_type', $this->submission->getMorphClass())
            ->where('assoc_id', $this->submission->id)
            ->unless($this->knowsReviewers, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('sender_id', $this->reader->id)
                ->orWhereHas('recipientUsers', fn (Builder $query) => $query->without('settingRows')->whereKey($this->reader->id))));
    }

    /**
     * @param  EloquentCollection<int, EventLogEntry>  $entries
     * @return Collection<int, EventLogEntry> by id
     */
    private function readable(EloquentCollection $entries): Collection
    {
        $entries->load(['user', 'impersonatedUser']);

        if (! $this->knowsReviewers && $entries->isNotEmpty()) {
            $anonymity = new ReviewerAnonymity($this->submission);
            $entries->each($anonymity->hideReviewer(...));
        }

        LoggedFiles::load($entries, $this->reader);

        return $entries->keyBy('log_id');
    }
}
