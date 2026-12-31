<?php

namespace App\Website\Blocks\Homepage;

use App\Queries\Articles;
use App\Website\GalleyLinks;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Site;
use Pkp\Core\Website\Themes;

/** What was published last, in the journal or in all journals of the site. */
final readonly class LatestArticlesBlock implements HomepageBlock
{
    private const int ARTICLES = 9;

    /** Of the page in the query of the address. */
    private const string PAGE = 'publishedPublicationsPage';

    public function __construct(
        private Articles $articles,
        private GalleyLinks $galleys,
        private Themes $themes,
    ) {}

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

        $contents = $this->themes->of($owner)->contents();
        $latest = $this->articles->latest($owner instanceof Journal ? $owner : null)->with(GalleyLinks::WITH);
        $isPaged = $contents->latestIsContinuous && $owner instanceof Journal;
        $articles = $isPaged
            ? $this->articles->outsideIssues($latest)->paginate($owner->items_per_page, pageName: self::PAGE)
            : $latest->limit(self::ARTICLES)->get();

        return $articles->isEmpty() ? null : [
            'articles' => $articles,
            'galleys' => $this->galleys->textsOfAnyJournal($isPaged ? $articles->getCollection() : $articles),
            // Where the text of the block can lead to.
            'browseUrl' => $owner instanceof Journal ? url("$owner->path/issue/archive") : url('index/search'),
            'showJournal' => $owner instanceof Site,
        ];
    }
}
