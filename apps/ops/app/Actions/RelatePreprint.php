<?php

namespace App\Actions;

use App\Enums\RelationStatus;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\MarkPublicationChanged;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

/** Says whether there is an article of a version, and where. */
final readonly class RelatePreprint
{
    public function __construct(private MarkPublicationChanged $mark) {}

    public function handle(Publication $publication, RelationStatus $status, ?string $vorDoi, User $actor): void
    {
        DB::transaction(function () use ($publication, $status, $vorDoi, $actor) {
            $publication->update(['relation_status' => $status, 'vor_doi' => $status === RelationStatus::Published ? $vorDoi : null]);
            $this->mark->handle($publication, $actor);
        });
    }
}
