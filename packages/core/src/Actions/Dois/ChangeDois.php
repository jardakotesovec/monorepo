<?php

namespace Pkp\Core\Actions\Dois;

use Illuminate\Support\Collection;
use Pkp\Core\Dois\BulkResult;
use Pkp\Core\Dois\DoiAssigner;
use Pkp\Core\Dois\DoiEntry;
use Pkp\Core\Dois\DoiInventory;
use Pkp\Core\Dois\DoiItems;
use Pkp\Core\Dois\DoiProblem;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Dois\VersionDois;
use Pkp\Core\Enums\DoiAction;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Support\Html;

/** Do the same with the DOIs of many submissions, and of what belongs to none. */
final readonly class ChangeDois
{
    public function __construct(private DoiItems $items, private DoiAssigner $assigner, private DepositDois $deposit) {}

    /** @param Collection<int, covariant Model> $subjects of this context */
    public function handle(Context $context, Collection $subjects, DoiAction $action, User $actor): BulkResult
    {
        $settings = new DoiSettings($context)->ensureEnabled();
        $inventory = new DoiInventory($settings);
        $result = new BulkResult;

        foreach ($subjects as $subject) {
            $type = $this->typeOf($subject);
            $subject->setRelation('context', $context);

            try {
                match ($action) {
                    DoiAction::Assign => $this->assign($subject, $settings, $inventory, $actor),
                    DoiAction::MarkRegistered => $this->markRegistered($subject, $inventory),
                    DoiAction::MarkUnregistered => $this->mark($inventory->all($subject), DoiStatus::Unregistered),
                    DoiAction::MarkStale => $this->markStale($subject, $inventory),
                    DoiAction::Deposit => $this->deposit->handle($context, $subject, again: true),
                };
                $result->succeed($type, $subject->getKey());
            } catch (StateConflict $problem) {
                $result->fail($type, $subject->getKey(), $problem->reason, $problem->getMessage());
            }
        }

        return $result;
    }

    private function assign(Model $subject, DoiSettings $settings, DoiInventory $inventory, User $actor): void
    {
        $problems = $subject instanceof Submission
            ? array_merge([], ...array_map(
                fn (VersionDois $version) => $this->assigner->assignTo($version->publication, $actor),
                $inventory->versions($subject),
            ))
            : array_values(array_filter(array_map(fn (DoiEntry $entry) => $this->assigner->assign($entry, $settings, $actor), $inventory->of($subject))));

        if ($problems !== []) {
            throw new StateConflict(
                $problems[0]->code,
                implode(' ', array_unique(array_map(fn (DoiProblem $problem) => $problem->message, $problems))),
            );
        }
    }

    private function markRegistered(Model $subject, DoiInventory $inventory): void
    {
        $dois = $inventory->published($subject);

        if ($dois->isEmpty() && $inventory->all($subject)->isNotEmpty()) {
            throw new StateConflict('not_published', __("doi.{$this->typeOf($subject)}.notPublished", ['pubObjectTitle' => $this->titleOf($subject)]));
        }

        $this->mark($dois, DoiStatus::Registered);
    }

    private function markStale(Model $subject, DoiInventory $inventory): void
    {
        $dois = $inventory->all($subject)->filter(fn (Doi $doi) => in_array($doi->status, [DoiStatus::Submitted, DoiStatus::Registered], true));

        if ($dois->isEmpty()) {
            throw new StateConflict('not_registered', __('doi.incorrectStaleStatus', ['pubObjectTitle' => $this->titleOf($subject)]));
        }

        $this->mark($dois, DoiStatus::Stale);
    }

    /** "submission", or as in DoiItems::types(). */
    private function typeOf(Model $subject): string
    {
        return $subject instanceof Submission ? 'submission' : $this->items->of($subject)[0]->type;
    }

    private function titleOf(Model $subject): string
    {
        return $subject instanceof Submission
            ? Html::text((string) $subject->publications->find($subject->current_publication_id)?->fullTitle())
            : (string) ($subject->getRelationValue('doi')->doi ?? $this->items->of($subject)[0]->label);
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
