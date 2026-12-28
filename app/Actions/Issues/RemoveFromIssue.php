<?php

namespace App\Actions\Issues;

use App\Actions\Publications\UnpublishPublication;
use App\Enums\PublicationStatus;
use App\Models\Issue;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Takes one version of an article out of its issue. If it was published or scheduled, it is not any more. */
final readonly class RemoveFromIssue
{
    public function __construct(private UnpublishPublication $unpublishPublication) {}

    public function handle(Publication $publication, ?User $actor): void
    {
        DB::transaction(function () use ($publication, $actor) {
            Issue::lockRow($publication->issue_id);
            // Somebody else may have published it since it was loaded.
            $publication->refresh();

            if (in_array($publication->status, [PublicationStatus::Published, PublicationStatus::Scheduled], true)) {
                $this->unpublishPublication->handle($publication, $actor);
            }

            $publication->update(['issue_id' => null, 'seq' => 0]);
            $publication->unsetRelation('issue');
        });
    }
}
