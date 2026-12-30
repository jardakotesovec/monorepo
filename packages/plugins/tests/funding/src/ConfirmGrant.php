<?php

namespace Funding;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;
use Pkp\Core\Submissions\AssignedAuthors;

/** An editor has asked the funder whether there is such a grant. */
final readonly class ConfirmGrant
{
    public function __construct(private ActivityLog $log, private Notifier $notifier) {}

    public function handle(Grant $grant, User $actor): void
    {
        DB::transaction(function () use ($grant, $actor) {
            // Of two editors at the same time only one does it.
            if (Grant::query()->whereKey($grant->id)->whereNull('confirmed_at')->update(['confirmed_at' => now()]) === 0) {
                throw new StateConflict('already_confirmed', __('plugins.funding.grant.confirmed.already'));
            }

            $submission = $grant->submission;
            $this->log->record($submission, SubmissionLogEvent::PluginEvent, $actor,
                ['data' => ['funder' => $grant->funder]], 'plugins.funding.log.grantConfirmed');
            $this->notifier->send(FundingNotification::GrantConfirmed, $submission->context, AssignedAuthors::of($submission), $submission);
        });

        $grant->refresh();
    }
}
