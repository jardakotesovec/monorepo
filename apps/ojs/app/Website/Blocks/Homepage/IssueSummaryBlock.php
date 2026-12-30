<?php

namespace App\Website\Blocks\Homepage;

use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Site;

/** The current issue without its articles. */
final readonly class IssueSummaryBlock implements HomepageBlock
{
    public function __construct(private CurrentIssue $current, private PublicFiles $files) {}

    public function key(): string
    {
        return 'homepage-blocks.issue-summary';
    }

    public function title(): string
    {
        return __('manager.homepageBlocks.issueSummary');
    }

    public function view(): string
    {
        return 'components.homepage-blocks.issue-summary';
    }

    public function isFor(Journal|Site $owner): bool
    {
        return $owner instanceof Journal;
    }

    public function data(Journal|Site $owner): ?array
    {
        $issue = $this->current->of($owner);

        return $issue === null ? null : [
            'issue' => $issue,
            'cover' => $this->files->describe($owner, $issue->cover()),
            'archiveUrl' => url("$owner->path/issue/archive"),
        ];
    }
}
