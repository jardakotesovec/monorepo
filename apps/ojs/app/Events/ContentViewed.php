<?php

namespace App\Events;

use App\Enums\UsageType;
use App\Models\Issue;
use App\Models\IssueGalley;
use Pkp\Core\Enums\WorkView;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Galleys\Galley;

/**
 * A reader has opened something of the journal. To be dispatched by whatever
 * sends it, once per page or file.
 *
 *     event(ContentViewed::galley($journal, $publication, $galley, $file));
 */
final readonly class ContentViewed
{
    private function __construct(
        public UsageType $type,
        public Journal $journal,
        public ?Publication $publication = null,
        public ?Galley $galley = null,
        public ?SubmissionFile $file = null,
        public ?Issue $issue = null,
        public ?IssueGalley $issueGalley = null,
    ) {}

    public static function homepage(Journal $journal): self
    {
        return new self(UsageType::Homepage, $journal);
    }

    public static function issue(Journal $journal, Issue $issue): self
    {
        return new self(UsageType::IssueContents, $journal, issue: $issue);
    }

    public static function issueGalley(Journal $journal, Issue $issue, IssueGalley $galley): self
    {
        return new self(UsageType::IssueGalley, $journal, issue: $issue, issueGalley: $galley);
    }

    public static function abstract(Journal $journal, Publication $publication): self
    {
        return new self(UsageType::Abstract, $journal, $publication);
    }

    /** The galley itself. Not the pictures and styles in it. */
    public static function galley(Journal $journal, Publication $publication, Galley $galley, SubmissionFile $file): self
    {
        return new self(UsageType::from(WorkView::of($file)->value), $journal, $publication, $galley, $file);
    }

    public static function jats(Journal $journal, Publication $publication): self
    {
        return new self(UsageType::Jats, $journal, $publication);
    }

    /** What is not published is only seen by people of the journal. */
    public function isPublic(): bool
    {
        return ($this->publication === null || $this->publication->isPublished())
            && ($this->issue === null || (bool) $this->issue->published);
    }
}
