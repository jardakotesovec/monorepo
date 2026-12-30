<?php

namespace App\Events;

use App\Enums\UsageType;
use App\Models\Chapter;
use App\Models\PublicationFormat;
use Pkp\Core\Enums\WorkView;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Models\SubmissionFile;

/**
 * A reader has opened something of the press. To be dispatched by whatever
 * sends it, once per page or file.
 *
 *     event(ContentViewed::file($press, $publication, $format, $file));
 */
final readonly class ContentViewed
{
    private function __construct(
        public UsageType $type,
        public Press $press,
        public ?Series $series = null,
        public ?Publication $publication = null,
        public ?int $chapterId = null,
        public ?PublicationFormat $format = null,
        public ?SubmissionFile $file = null,
    ) {}

    /** Also every page of the catalog, which many presses have as their home page. */
    public static function homepage(Press $press): self
    {
        return new self(UsageType::Homepage, $press);
    }

    public static function series(Press $press, Series $series): self
    {
        return new self(UsageType::Series, $press, $series);
    }

    public static function book(Press $press, Publication $publication): self
    {
        return new self(UsageType::Book, $press, publication: $publication);
    }

    public static function chapter(Press $press, Publication $publication, Chapter $chapter): self
    {
        return new self(UsageType::Chapter, $press, publication: $publication, chapterId: $chapter->id);
    }

    /** Of the whole book or of a chapter. */
    public static function file(Press $press, Publication $publication, PublicationFormat $format, SubmissionFile $file): self
    {
        return new self(UsageType::from(WorkView::of($file)->value), $press, null, $publication, $file->chapter_id, $format, $file);
    }

    /** What is not published is only seen by people of the press. */
    public function isPublic(): bool
    {
        return $this->publication === null || $this->publication->isPublished();
    }
}
