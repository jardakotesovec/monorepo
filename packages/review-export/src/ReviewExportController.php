<?php

namespace Pkp\ReviewExport;

use Illuminate\Http\Response;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Review\ReviewAction;

/** A review as a file. */
final class ReviewExportController
{
    /** The review as a file: XML for other systems, HTML to read and print. */
    public function __invoke(ExportReviewRequest $request, Context $context, Submission $submission, ReviewAssignment $reviewAssignment): Response
    {
        ReviewAction::Export->assertPossible($reviewAssignment);
        $export = new ReviewExport($reviewAssignment->load(ReviewExport::RELATIONS), $request->boolean('forAuthor'));

        return match ($request->validated('format')) {
            'xml' => $this->download($export->xml(), 'application/xml', "review-$reviewAssignment->id.xml"),
            'pdf' => $this->download($export->pdf(), 'application/pdf', "review-$reviewAssignment->id.pdf"),
            default => $this->download($export->html(), 'text/html; charset=UTF-8', "review-$reviewAssignment->id.html"),
        };
    }

    private function download(string $content, string $type, string $name): Response
    {
        return response($content, headers: [
            'Content-Type' => $type,
            // Never shown on this site: the text comes from somebody else.
            'Content-Disposition' => "attachment; filename=\"$name\"",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
