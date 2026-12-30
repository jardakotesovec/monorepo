<?php

namespace Pkp\Core\Search;

use Carbon\CarbonImmutable;
use Pkp\Core\Models\Context;

/** What a reader is looking for. All conditions have to be true; of a list, one of its values. */
final readonly class SearchQuery
{
    /**
     * @param  Context|null  $context  null for all of the site
     * @param  string|null  $text  anywhere in the work
     * @param  list<int>  $sectionIds
     * @param  list<int>  $categoryIds
     * @param  list<string>  $keywords
     * @param  list<string>  $subjects
     * @param  list<string>  $funders
     * @param  list<string>  $reviewers  of open reviews
     * @param  CarbonImmutable|null  $from  first day of the publication
     * @param  CarbonImmutable|null  $to  last day of the publication
     * @param  'relevance'|'publicationDate'|'-publicationDate'|'title'|'-title'  $sort
     */
    public function __construct(
        public ?Context $context = null,
        public ?string $text = null,
        public ?string $title = null,
        public ?string $abstract = null,
        public ?string $body = null,
        public ?string $author = null,
        public array $sectionIds = [],
        public array $categoryIds = [],
        public array $keywords = [],
        public array $subjects = [],
        public array $funders = [],
        public array $reviewers = [],
        public ?CarbonImmutable $from = null,
        public ?CarbonImmutable $to = null,
        public string $sort = 'relevance',
    ) {}
}
