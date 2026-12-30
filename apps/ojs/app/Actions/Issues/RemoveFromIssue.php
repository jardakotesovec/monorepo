<?php

namespace App\Actions\Issues;

use App\Models\Issue;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\UnpublishPublication;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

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
