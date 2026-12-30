<?php

namespace Pkp\Core\Decisions;

use Pkp\Core\Models\SubmissionFile;

/** What an editor adds to a decision. */
final readonly class DecisionInput
{
    /**
     * @param  Letter|null  $toAuthors  null: they are not told
     * @param  Letter|null  $toReviewers  goes to each of them separately
     * @param  Letter|null  $toEditors  explains a recommendation, which cannot be made without
     * @param  iterable<SubmissionFile>  $files  copied to the next stage or round
     * @param  bool|null  $requestFee  ask the authors for the publication fee, or waive it
     * @param  int|null  $reviewRoundId  the round the editor was looking at
     */
    public function __construct(
        public ?Letter $toAuthors = null,
        public ?Letter $toReviewers = null,
        public ?Letter $toEditors = null,
        public iterable $files = [],
        public ?bool $requestFee = null,
        public ?int $reviewRoundId = null,
    ) {}
}
