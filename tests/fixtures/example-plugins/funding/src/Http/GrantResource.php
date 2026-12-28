<?php

namespace Funding\Http;

use App\Http\Resources\Resource;
use Funding\Grant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** @mixin Grant */
final class GrantResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'submissionId' => $this->submission_id,
            // Only in the list of the journal.
            'submissionTitle' => $this->whenLoaded('submission', fn () => $this->submission->currentPublication?->fullTitle()),
            'funder' => $this->funder,
            'number' => $this->number,
            'reportDueDate' => $this->report_due_date?->toDateString(),
            'reportDate' => $this->report_date?->toDateString(),
            'isConfirmed' => $this->confirmed_at !== null,
            // Not in the list of the journal either, where it would take queries for each submission.
            'can' => $this->when($request->route('submission') !== null, fn () => [
                'confirm' => $this->confirmed_at === null && Gate::allows('confirmGrants', $request->route('submission')),
            ]),
        ];
    }
}
