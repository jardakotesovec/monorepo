<?php

namespace App\Actions\Publications;

use App\Publications\IssuePlacement;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Concerns\LocksSubmission;
use Pkp\Core\Actions\Publications\UpdatePublication;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

/** Changes the metadata of a version, and in which issue it appears. */
final readonly class UpdateArticle
{
    use LocksSubmission;

    public function __construct(private IssuePlacement $placement, private UpdatePublication $update) {}

    /** @param array<string, mixed> $changes as UpdatePublication takes them */
    public function handle(Publication $publication, array $changes, User $actor): void
    {
        DB::transaction(function () use ($publication, $changes, $actor) {
            if (array_key_exists('issue_id', $changes) || array_key_exists('issue_assignment', $changes)) {
                $this->placement->lock($changes['issue_id'] ?? $publication->issue_id);
                $this->lockVersions($publication);
                $changes = [...$changes, ...$this->placement->follow($publication, $changes)];
            }

            $this->update->handle($publication, $changes, $actor);
        });
    }
}
