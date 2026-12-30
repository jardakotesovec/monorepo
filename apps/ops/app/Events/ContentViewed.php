<?php

namespace App\Events;

use App\Enums\UsageType;
use Pkp\Core\Enums\WorkView;
use Pkp\Core\Models\Context as Server;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Galleys\Galley;

/**
 * A reader has opened something of the server. To be dispatched by whatever
 * sends it, once per page or file.
 *
 *     event(ContentViewed::galley($server, $publication, $galley, $file));
 */
final readonly class ContentViewed
{
    private function __construct(
        public UsageType $type,
        public Server $server,
        public ?Publication $publication = null,
        public ?Galley $galley = null,
        public ?SubmissionFile $file = null,
    ) {}

    public static function homepage(Server $server): self
    {
        return new self(UsageType::Homepage, $server);
    }

    public static function preprint(Server $server, Publication $publication): self
    {
        return new self(UsageType::Preprint, $server, $publication);
    }

    public static function galley(Server $server, Publication $publication, Galley $galley, SubmissionFile $file): self
    {
        return new self(UsageType::from(WorkView::of($file)->value), $server, $publication, $galley, $file);
    }

    /** What is not posted is only seen by people of the server. */
    public function isPublic(): bool
    {
        return $this->publication === null || $this->publication->isPublished();
    }
}
