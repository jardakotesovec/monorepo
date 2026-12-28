<?php

namespace App\Extensions\Contracts;

use App\Search\SearchDocument;
use App\Search\SearchQuery;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Finds published articles for readers. The one of the application uses the
 * database. A plugin can add another one, which config('ojs.search.engine')
 * chooses by name.
 */
interface SearchEngine
{
    /** The same for ever, e.g. "opensearch". */
    public function name(): string;

    /** Add the article, or replace what is known about it. */
    public function index(SearchDocument $document): void;

    /** The article is not published any more. */
    public function remove(int $submissionId): void;

    /**
     * Ids of submissions in the order that the query asks for. What is not
     * published, or belongs to a journal that is not online, must not be found.
     *
     * @return LengthAwarePaginator<int, int>
     */
    public function search(SearchQuery $query, int $page, int $perPage): LengthAwarePaginator;
}
