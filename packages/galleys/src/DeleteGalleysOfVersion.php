<?php

namespace Pkp\Galleys;

use Pkp\Core\Events\PublicationDeleting;

/** With their files, which no foreign key deletes. */
final readonly class DeleteGalleysOfVersion
{
    public function __construct(private DeleteGalley $delete) {}

    public function handle(PublicationDeleting $event): void
    {
        $event->publication->galleys()->with('submissionFile')->get()->each(fn (Galley $galley) => $this->delete->handle($galley, $event->actor));
    }
}
