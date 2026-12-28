<?php

namespace App\Website\Blocks\Homepage;

use App\Extensions\Contracts\HomepageBlock;
use App\Models\Journal;
use App\Models\Site;
use App\Website\IssuePresenter;

/** The current issue with its table of contents. */
final readonly class IssueContentsBlock implements HomepageBlock
{
    public function __construct(private CurrentIssue $current, private IssuePresenter $presenter) {}

    public function key(): string
    {
        return 'homepage-blocks.issue-toc';
    }

    public function title(): string
    {
        return __('manager.homepageBlocks.issueToc');
    }

    public function view(): string
    {
        return 'components.homepage-blocks.issue-toc';
    }

    public function isFor(Journal|Site $owner): bool
    {
        return $owner instanceof Journal;
    }

    public function data(Journal|Site $owner): ?array
    {
        $issue = $this->current->of($owner);

        return $issue === null ? null : [
            ...$this->presenter->data($issue),
            'archiveUrl' => url("$owner->path/issue/archive"),
        ];
    }
}
