<?php

namespace App\Website\Blocks\Homepage;

use App\Enums\PublishingMode;
use App\Extensions\Contracts\HomepageBlock;
use App\Models\Journal;
use App\Models\Site;
use App\Queries\Articles;
use App\Website\GalleyLinks;

/** What was published last, in the journal or in all journals of the site. */
final readonly class LatestArticlesBlock implements HomepageBlock
{
    private const int ARTICLES = 9;

    public function __construct(private Articles $articles, private GalleyLinks $galleys) {}

    public function key(): string
    {
        return 'homepage-blocks.latest-articles';
    }

    public function title(): string
    {
        return __('submissions.published.latest');
    }

    public function view(): string
    {
        return 'components.homepage-blocks.latest-articles';
    }

    public function isFor(Journal|Site $owner): bool
    {
        return true;
    }

    public function data(Journal|Site $owner): ?array
    {
        if ($owner instanceof Journal && $owner->publishing_mode === PublishingMode::None) {
            return null;
        }

        $articles = $this->articles->latest($owner instanceof Journal ? $owner : null)->with(GalleyLinks::WITH)->limit(self::ARTICLES)->get();

        return $articles->isEmpty() ? null : [
            'articles' => $articles,
            'galleys' => $this->galleys->ofAnyJournal($articles),
            // Where the text of the block can lead to.
            'browseUrl' => $owner instanceof Journal ? url("$owner->path/issue/archive") : url('index/search'),
            'showJournal' => $owner instanceof Site,
        ];
    }
}
