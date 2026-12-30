<?php

namespace App\Listeners;

use App\Actions\DeletePublicationFormat;
use App\Models\PublicationFormat;
use Pkp\Core\Events\PublicationDeleting;

/** With their files. The database deletes the chapters itself. */
final readonly class DeleteFormatsOfVersion
{
    public function __construct(private DeletePublicationFormat $delete) {}

    public function handle(PublicationDeleting $event): void
    {
        $event->publication->publicationFormats()->get()->each(fn (PublicationFormat $format) => $this->delete->handle($format, $event->actor));
    }
}
