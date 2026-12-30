<?php

namespace Pkp\Core\Http\Controllers\Api\Publications;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\MarkPublicationChanged;
use Pkp\Core\Actions\SaveOrder;
use Pkp\Core\Http\Requests\OrderRequest;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/** The order of contributors, references, data citations, funders and what readers get. */
final readonly class PartOrderController
{
    public function __construct(private SaveOrder $order, private MarkPublicationChanged $mark) {}

    /** @param Publication|null $publication null for funders, which all versions share */
    public function __invoke(OrderRequest $request, Context $context, Submission $submission, ?Publication $publication = null): Response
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
