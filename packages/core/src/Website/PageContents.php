<?php

namespace Pkp\Core\Website;

/**
 * What the pages of a theme show. The application asks for it before it looks
 * things up, so that it does not have to know the options of any theme.
 */
final readonly class PageContents
{
    /**
     * @param  list<string>  $homeBlocks  names of the blocks of the home page, in their order
     * @param  list<string>  $highlightedMetadata  names of the blocks above the text on the page of a work
     * @param  list<string>  $sidebarMetadata  names of the blocks beside it
     * @param  list<string>  $shareLinks  names of the services
     * @param  bool  $fullTextsInLists  links to the files of the works in a table of contents
     * @param  bool  $latestIsContinuous  the latest works of the home page are only those that came out by themselves, in pages
     * @param  bool  $commentsByVersion  the comments of all versions of a work are on the page, each with its own
     * @param  bool  $searchListsAll  the search page lists everything until somebody searches
     */
    public function __construct(
        public array $homeBlocks = [],
        public array $highlightedMetadata = [],
        public array $sidebarMetadata = [],
        public array $shareLinks = [],
        public bool $showsUsage = false,
        public bool $fullTextsInLists = false,
        public bool $coversInLists = false,
        public bool $latestIsContinuous = false,
        public bool $commentsByVersion = false,
        public bool $searchListsAll = false,
    ) {}
}
