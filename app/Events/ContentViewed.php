<?php

namespace App\Events;

use App\Enums\GenreCategory;
use App\Enums\UsageFileType;
use App\Enums\UsageType;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\IssueGalley;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\SubmissionFile;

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
        $genre = $file->loadMissing('genre')->genre;
        $isFullText = $genre === null || ($genre->category === GenreCategory::Document && ! $genre->supplementary && ! $genre->dependent);

        return new self($isFullText ? UsageType::Galley : UsageType::SupplementaryFile, $journal, $publication, $galley, $file);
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

    public function fileType(): ?UsageFileType
    {
        return $this->file === null ? null : UsageFileType::of($this->file->loadMissing('file')->file->mimetype);
    }
}
