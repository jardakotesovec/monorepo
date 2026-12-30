<?php

namespace App\Website\Blocks;

use App\Catalog\Covers;
use App\Queries\Books;
use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Site;

/** The books that stand first in the catalog, on the home page if the press wants it. */
final readonly class FeaturedBooksBlock implements HomepageBlock
{
    public function __construct(private Books $books, private Covers $covers) {}

    public function key(): string
    {
        return 'homepage-blocks.featured-books';
    }

    public function title(): string
    {
        return __('catalog.featured');
    }

    public function view(): string
    {
        return 'components.homepage-blocks.books';
    }

    public function isFor(Press|Site $owner): bool
    {
        return $owner instanceof Press;
    }

    public function data(Press|Site $owner): ?array
    {
        if ($owner instanceof Site || ! $owner->getAttribute('display_featured_books')) {
            return null;
        }

        $books = $this->books->featured($owner)->get();

        return $books->isEmpty() ? null : ['title' => $this->title(), 'books' => $books, 'covers' => $this->covers->ofBooks($books)];
    }
}
