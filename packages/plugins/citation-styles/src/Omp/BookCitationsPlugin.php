<?php

namespace CitationStyles\Omp;

use App\Queries\ChapterPage;
use CitationStyles\CitationStylesPlugin;
use CitationStyles\KindOfWork;

final class BookCitationsPlugin extends CitationStylesPlugin
{
    public function register(): void
    {
        $this->app->bind(KindOfWork::class, Book::class);
    }

    public function boot(): void
    {
        parent::boot();
        $this->fill('chapter.actions', 'citation-styles::button', fn (ChapterPage $chapter) => $this->button(Chapter::cite($chapter)));
    }
}
