<?php

namespace App\Queries;

use App\Models\Publication;
use App\Models\Section;
use Illuminate\Database\Eloquent\Collection;

/** A heading in the table of contents with the articles below it. */
final readonly class IssueSection
{
    /** @param Collection<int, Publication> $articles */
    public function __construct(public Section $section, public Collection $articles) {}

    /** Whether readers see who wrote this article. */
    public function showsAuthorsOf(Publication $article): bool
    {
        return ! $this->section->hide_author && ! $article->hide_author;
    }
}
