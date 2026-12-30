<?php

namespace App\Website\Blocks;

use App\Catalog\Covers;
use App\Queries\Books;
use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Site;

/** What the editors chose as new, on the home page if the press wants it. */
final readonly class NewReleasesBlock implements HomepageBlock
{
    public function __construct(private Books $books, private Covers $covers) {}

    public function key(): string
    {
        return 'homepage-blocks.new-releases';
    }

    public function title(): string
    {
        return __('catalog.newReleases');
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
        if ($owner instanceof Site || ! $owner->getAttribute('display_new_releases')) {
            return null;
        }

        $books = $this->books->newReleases($owner)->get();

        return $books->isEmpty() ? null : ['title' => $this->title(), 'books' => $books, 'covers' => $this->covers->ofBooks($books)];
    }
}
