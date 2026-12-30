<?php

namespace App\Actions\Issues;

use App\Enums\IssueAccess;
use App\Events\IssuePublished;
use App\Models\Issue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\PublishPublication;
use Pkp\Core\Context\ContextIdentity;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

/** Puts an issue online, with every article that is scheduled for it. */
final readonly class PublishIssue
{
    public function __construct(private PublishPublication $publishPublication, private ContextIdentity $identity) {}

    /**
     * @param  bool  $makeCurrent  show it as the current issue of the journal
     * @param  bool  $notifyReaders  tell the readers of the journal
     */
    public function handle(Issue $issue, ?User $actor, bool $makeCurrent = true, bool $notifyReaders = false): Issue
    {
        return DB::transaction(function () use ($issue, $actor, $makeCurrent, $notifyReaders) {
            // Of two editors who click at the same time only one publishes it, and readers hear of it once.
            if (Issue::query()->toBase()->where('issue_id', $issue->id)->lockForUpdate()->value('published')) {
                throw new StateConflict('issue_already_published', __('editor.issues.alreadyPublished'));
            }

            $journal = $issue->context;

            if ($notifyReaders && $journal->publishing_mode === PublishingMode::None) {
                throw new StateConflict('journal_not_published_here', __('editor.issues.readersCannotBeNotified'));
            }

            $this->identity->giveTo($issue, $journal);
            $issue->fill([
                'published' => true,
                'date_published' => $issue->date_published ?? now(),
                ...$this->access($journal),
            ])->save();

            if ($makeCurrent) {
                $journal->update(['current_issue_id' => $issue->id]);
            }

            $issue->publications()
                ->where('status', PublicationStatus::Scheduled)
                ->whereHas('submission', fn (Builder $query) => $query->where('status', '!=', SubmissionStatus::Declined))
                ->with(['submission', 'contributors'])
                ->orderBy('publication_id')
                ->get()
                ->each(fn (Publication $publication) => $this->publishPublication->handle($publication->setRelation('issue', $issue), $actor));

            IssuePublished::dispatch($issue, $actor, $notifyReaders);

            return $issue;
        });
    }

    /** @return array<string, mixed> with delayed open access, subscribers read an issue first */
    private function access(Journal $journal): array
    {
        return $journal->publishing_mode === PublishingMode::Subscription && $journal->delayed_open_access_duration > 0
            ? [
                'access_status' => IssueAccess::Subscription,
                'open_access_date' => today()->addMonthsNoOverflow($journal->delayed_open_access_duration),
            ]
            : [];
    }
}
