<?php

namespace App\Website\Blocks\Homepage;

use App\Enums\PublishingMode;
use App\Extensions\Contracts\HomepageBlock;
use App\Files\PublicFiles;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Site;
use Illuminate\Database\Eloquent\Collection;

/** The covers of the last issues. */
final readonly class RecentIssuesBlock implements HomepageBlock
{
    private const int ISSUES = 10;

    public function __construct(private PublicFiles $files) {}

    public function key(): string
    {
        return 'homepage-blocks.recent-issues';
    }

    public function title(): string
    {
        return __('issues.recentIssues');
    }

    public function view(): string
    {
        return 'components.homepage-blocks.recent-issues';
    }

    public function isFor(Journal|Site $owner): bool
    {
        return true;
    }

    public function data(Journal|Site $owner): ?array
    {
        $issues = $owner instanceof Journal ? $this->ofJournal($owner) : Issue::query()
            ->published()
            ->whereHas('journal', fn ($journal) => $journal->openToEverybody())
            ->with('journal')
            ->orderByDesc('date_published')
            ->orderByDesc('issue_id')
            ->limit(self::ISSUES)
            ->get();

        return $issues->isEmpty() ? null : [
            'issues' => $issues,
            'covers' => $issues->mapWithKeys(fn (Issue $issue) => [$issue->id => $this->files->describe($issue->journal, $issue->cover())])->all(),
            'showJournal' => $owner instanceof Site,
        ];
    }

    /** @return Collection<int, Issue> */
    private function ofJournal(Journal $journal): Collection
    {
        return $journal->publishing_mode === PublishingMode::None
            ? new Collection
            : $journal->issues()->published()->ordered()->limit(self::ISSUES)->get()->each->setRelation('journal', $journal);
    }
}
