<?php

namespace App\Website\Blocks\Homepage;

use App\Extensions\Contracts\HomepageBlock;
use App\Files\PublicFiles;
use App\Models\Journal;
use App\Models\Site;

/** All journals of the site. */
final readonly class JournalsBlock implements HomepageBlock
{
    public function __construct(private CurrentIssue $current, private PublicFiles $files) {}

    public function key(): string
    {
        return 'homepage-blocks.contexts';
    }

    public function title(): string
    {
        return __('search.allJournals');
    }

    public function view(): string
    {
        return 'components.homepage-blocks.contexts';
    }

    public function isFor(Journal|Site $owner): bool
    {
        return $owner instanceof Site;
    }

    public function data(Journal|Site $owner): array
    {
        $journals = Journal::query()->where('enabled', true)
            ->with('currentIssue')
            ->orderBy('seq')->orderBy('journal_id')->get();

        return [
            'journals' => $journals,
            'withIssue' => $journals->filter(fn (Journal $journal) => $this->current->of($journal) !== null)->modelKeys(),
            'thumbnails' => $journals->mapWithKeys(fn (Journal $journal) => [$journal->id => $this->files->describe($journal, $journal->journal_thumbnail->best())])->all(),
        ];
    }
}
