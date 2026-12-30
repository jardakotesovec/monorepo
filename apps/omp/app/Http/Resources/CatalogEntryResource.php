<?php

namespace App\Http\Resources;

use App\Catalog\CatalogEntry;
use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;

/** @mixin CatalogEntry */
final class CatalogEntryResource extends Resource
{
    public function toArray(Request $request): array
    {
        $book = $this->book;

        return [
            // The number of the submission. All versions of a book are one entry.
            'id' => $book->submission_id,
            'publicationId' => $book->id,
            'title' => $book->fullTitle(),
            'authorsShort' => $book->authorsShort(),
            'section' => $book->section ? ['id' => $book->section->id, 'title' => (string) $book->section->name()] : null,
            'publicationDate' => $book->date_published?->toDateString(),
            'url' => $book->url(),
            'coverImage' => $this->cover,
            'isFeatured' => $this->isFeatured,
            'isNewRelease' => $this->isNewRelease,
        ];
    }
}
