<?php

namespace App\Dois;

use App\Enums\DoiType;
use App\Models\Doi;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Publication;
use App\Models\ReviewAssignment;

/** Something that has a DOI or can get one. */
final readonly class DoiEntry
{
    public function __construct(
        public DoiType $type,
        public int $itemId,
        /** For people, e.g. "PDF" for a galley. */
        public string $label,
        public ?Doi $doi,
        /** Only what is public can be registered. */
        public bool $isPublished,
    ) {}

    public static function of(Publication|Galley|Issue|ReviewAssignment $item, bool $isPublished): self
    {
        return new self(DoiType::of($item), $item->id, match (true) {
            $item instanceof Publication => __('common.publication'),
            $item instanceof Galley => (string) $item->label,
            $item instanceof Issue => __('issue.issue'),
            default => __('submission.peerReview.identified', ['identifier' => $item->id]),
        }, $item->doi, $isPublished);
    }
}
