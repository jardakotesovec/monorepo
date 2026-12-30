<?php

namespace Pkp\Core\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Pkp\Core\Actions\Dois\DepositDois;
use Pkp\Core\Dois\DoiInventory;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;
use Pkp\Core\Queries\DoiList;
use Pkp\Core\Support\CurrentContext;

/** Queue a deposit for everything in a context that its registration agency has to be told about. */
final class DepositAllDois implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 3600;

    public function __construct(public readonly int $contextId) {}

    public function uniqueId(): string
    {
        return (string) $this->contextId;
    }

    public function handle(CurrentContext $current, DepositDois $deposit): void
    {
        $context = Context::find($this->contextId);

        if ($context === null) {
            return;
        }

        $current->run($context, function () use ($context, $deposit) {
            $settings = new DoiSettings($context);
            $queue = function (Model $subject) use ($context, $deposit) {
                try {
                    $deposit->handle($context, $subject);
                } catch (StateConflict) {
                    // Changed by somebody in the meantime, or of a type the agency does not take.
                }
            };

            new DoiList($settings)->submissionsToDeposit()->with(DoiInventory::relations())->chunkById(100, fn ($submissions) => $submissions->each($queue));

            foreach (array_keys($settings->types, null, true) as $type) {
                DoiList::itemsToDeposit(IdentifiedKind::named($type, $context)->items)->with('doi')->chunkById(100, fn ($items) => $items->each($queue));
            }
        });
    }
}
