<?php

namespace App\Actions\Issues;

use App\Events\IssueChanged;
use App\Events\IssueCreated;
use App\Models\Issue;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\User;

/** Saves a new or changed issue with its cover. */
final readonly class SaveIssue
{
    public function __construct(private PublicFiles $files) {}

    /**
     * @param  array<string, mixed>  $changes  by attribute name; localized values are merged
     * @param  array<string, array{uploadId?: int, altText?: string|null}|null>  $covers  by language, null removes one
     */
    public function handle(Issue $issue, array $changes, array $covers, User $actor): Issue
    {
        return DB::transaction(function () use ($issue, $changes, $covers, $actor) {
            $wasThere = $issue->exists;
            $issue->patch($changes);

            foreach ($covers as $locale => $new) {
                $present = $issue->cover($locale);
                $cover = $this->files->replace($issue->context, $present, $new, "issueCover_$locale", $actor);
                $issue->patch([
                    'cover_image' => [$locale => $cover['uploadName'] ?? null],
                    'cover_image_alt_text' => [$locale => $cover['altText'] ?? null],
                ]);
            }

            $issue->save();

            $wasThere ? IssueChanged::dispatch($issue) : IssueCreated::dispatch($issue, $actor);

            return $issue;
        });
    }
}
