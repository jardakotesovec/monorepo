<?php

namespace App\Actions\Dois;

use App\Dois\BulkResult;
use App\Dois\DoiAssigner;
use App\Dois\DoiInventory;
use App\Dois\DoiProblem;
use App\Dois\DoiSettings;
use App\Dois\VersionDois;
use App\Enums\DoiAction;
use App\Enums\DoiStatus;
use App\Exceptions\StateConflict;
use App\Models\Doi;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\User;
use App\Support\Html;
use Illuminate\Support\Collection;

/** Do the same with the DOIs of many submissions and issues. */
final readonly class ChangeDois
{
    public function __construct(private DoiAssigner $assigner, private DepositDois $deposit) {}

    /** @param Collection<int, Submission|Issue> $subjects of this journal */
    public function handle(Journal $journal, Collection $subjects, DoiAction $action, User $actor): BulkResult
    {
        $settings = new DoiSettings($journal)->ensureEnabled();
        $inventory = new DoiInventory($settings);
        $result = new BulkResult;

        foreach ($subjects as $subject) {
            $type = $subject instanceof Issue ? 'issue' : 'submission';
            $subject->setRelation('journal', $journal);

            try {
                match ($action) {
                    DoiAction::Assign => $this->assign($subject, $inventory, $actor),
                    DoiAction::MarkRegistered => $this->markRegistered($subject, $inventory),
                    DoiAction::MarkUnregistered => $this->mark($inventory->all($subject), DoiStatus::Unregistered),
                    DoiAction::MarkStale => $this->markStale($subject, $inventory),
                    DoiAction::Deposit => $this->deposit->handle($journal, $subject, again: true),
                };
                $result->succeed($type, $subject->id);
            } catch (StateConflict $problem) {
                $result->fail($type, $subject->id, $problem->reason, $problem->getMessage());
            }
        }

        return $result;
    }

    private function assign(Submission|Issue $subject, DoiInventory $inventory, User $actor): void
    {
        $problems = $subject instanceof Issue
            ? $this->assigner->assignToIssue($subject, $actor)
            : array_merge([], ...array_map(
                fn (VersionDois $version) => $this->assigner->assignTo($version->publication->setRelation('submission', $subject), $actor),
                $inventory->versions($subject),
            ));

        if ($problems !== []) {
            throw new StateConflict(
                $problems[0]->code,
                implode(' ', array_unique(array_map(fn (DoiProblem $problem) => $problem->message, $problems))),
            );
        }
    }

    private function markRegistered(Submission|Issue $subject, DoiInventory $inventory): void
    {
        $dois = $inventory->published($subject);

        if ($dois->isEmpty() && $inventory->all($subject)->isNotEmpty()) {
            throw new StateConflict('not_published', __(
                $subject instanceof Issue ? 'doi.issue.notPublished' : 'doi.submission.notPublished',
                ['pubObjectTitle' => $this->titleOf($subject)],
            ));
        }

        $this->mark($dois, DoiStatus::Registered);
    }

    private function markStale(Submission|Issue $subject, DoiInventory $inventory): void
    {
        $dois = $inventory->all($subject)->filter(fn (Doi $doi) => in_array($doi->status, [DoiStatus::Submitted, DoiStatus::Registered], true));

        if ($dois->isEmpty()) {
            throw new StateConflict('not_registered', __('doi.incorrectStaleStatus', ['pubObjectTitle' => $this->titleOf($subject)]));
        }

        $this->mark($dois, DoiStatus::Stale);
    }

    private function titleOf(Submission|Issue $subject): string
    {
        return $subject instanceof Issue ? $subject->identification() : Html::text((string) $subject->publications->find($subject->current_publication_id)?->fullTitle());
    }

    /** @param Collection<int, Doi> $dois */
    private function mark(Collection $dois, DoiStatus $status): void
    {
        if ($dois->isEmpty()) {
            throw new StateConflict('nothing_to_change', __('doi.error.nothingToChange'));
        }

        $dois->each(fn (Doi $doi) => $doi->forceFill([
            'status' => $status,
            // Who has marked it stale still has it registered there. Otherwise it is not known where.
            ...($status === DoiStatus::Stale ? [] : ['registration_agency' => null, 'registration_message' => null, 'registration_reference' => null]),
        ])->save());
    }
}
