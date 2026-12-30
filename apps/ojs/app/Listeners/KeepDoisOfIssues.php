<?php

namespace App\Listeners;

use App\Events\IssueChanged;
use App\Events\IssueCreated;
use App\Events\IssueDeleted;
use App\Events\IssuePublished;
use App\Events\IssueUnpublished;
use App\Models\Issue;
use Pkp\Core\Dois\DoiAssigner;
use Pkp\Core\Dois\DoiEntry;
use Pkp\Core\Dois\DoiItems;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Dois\DoiUpkeep;
use Pkp\Core\Enums\DoiCreationTime;
use Pkp\Core\Models\User;

/** Does for issues what the listener of the core with this name does for articles. */
final readonly class KeepDoisOfIssues
{
    public function __construct(private DoiItems $items, private DoiAssigner $assigner, private DoiUpkeep $upkeep) {}

    public function handleIssueCreated(IssueCreated $event): void
    {
        $this->assignIf(fn (DoiCreationTime $time) => $time === DoiCreationTime::Immediately, $event->issue, $event->actor);
    }

    public function handleIssuePublished(IssuePublished $event): void
    {
        $this->assignIf(fn (DoiCreationTime $time) => $time !== DoiCreationTime::Never, $event->issue, $event->actor);
        $this->upkeep->outdate([$event->issue->doi_id]);
    }

    public function handleIssueChanged(IssueChanged $event): void
    {
        $this->upkeep->outdate([$event->issue->doi_id]);
    }

    public function handleIssueUnpublished(IssueUnpublished $event): void
    {
        $this->upkeep->outdate([$event->issue->doi_id]);
    }

    public function handleIssueDeleted(IssueDeleted $event): void
    {
        $this->upkeep->deleteUnused($event->issue->loadMissing('context')->context);
    }

    /** @param callable(DoiCreationTime): bool $isTime */
    private function assignIf(callable $isTime, Issue $issue, ?User $actor): void
    {
        $settings = new DoiSettings($issue->loadMissing('context')->context);

        if ($isTime($settings->creationTime)) {
            array_map(fn (DoiEntry $entry) => $this->assigner->assign($entry, $settings, $actor), $this->items->of($issue));
        }
    }
}
