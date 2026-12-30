<?php

namespace App\Listeners;

use App\Actions\Payments\RecordPublicationFee;
use App\Actions\Payments\RequestPublicationFee;
use App\Enums\PublicationFeeStatus;
use Pkp\Core\Events\DecisionRecorded;

/** Whoever sends an article to review or accepts it says whether its authors have to pay. */
final readonly class SettlePublicationFee
{
    public function __construct(private RequestPublicationFee $request, private RecordPublicationFee $record) {}

    public function handle(DecisionRecorded $event): void
    {
        match ($event->requestFee) {
            true => $this->request->handle($event->decision->submission),
            false => $this->record->handle($event->decision->submission, PublicationFeeStatus::Waived, $event->decision->editor),
            null => null,
        };
    }
}
