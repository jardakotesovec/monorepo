<?php

namespace App\Http\Controllers\Api\Publications;

use App\Actions\Publications\MarkPublicationChanged;
use App\Actions\SaveOrder;
use App\Http\Requests\OrderRequest;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** The order of contributors, references, data citations, galleys and funders. */
final readonly class PartOrderController
{
    public function __construct(private SaveOrder $order, private MarkPublicationChanged $mark) {}

    /** @param Publication|null $publication null for funders, which all versions share */
    public function __invoke(OrderRequest $request, Journal $journal, Submission $submission, ?Publication $publication = null): Response
    {
        $owner = $publication ?? $submission;
        $publication ??= $submission->currentPublication->setRelation('submission', $submission);

        DB::transaction(function () use ($request, $owner, $publication) {
            $this->order->handle($owner->{$request->list()}(), $request->ids());
            $this->mark->handle($publication, $request->user(), isMetadata: false);
        });

        return response()->noContent();
    }
}
