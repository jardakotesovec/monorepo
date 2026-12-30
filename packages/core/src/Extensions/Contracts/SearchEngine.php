<?php

namespace Pkp\Core\Extensions\Contracts;

use Illuminate\Pagination\LengthAwarePaginator;
use Pkp\Core\Search\SearchDocument;
use Pkp\Core\Search\SearchQuery;

/**
 * Finds published works for readers. The one of the application uses the
 * database. A plugin can add another one, which config('pkp.search.engine')
 * chooses by name.
 */
interface SearchEngine
{
    /** The same for ever, e.g. "opensearch". */
    public function name(): string;

    /** Add the work, or replace what is known about it. */
    public function index(SearchDocument $document): void;

    /** The work is not published any more. */
    public function remove(int $submissionId): void;

    /**
     * Ids of submissions in the order that the query asks for. What is not
     * published, or belongs to a context that is not online, must not be found.
     *
     * @return LengthAwarePaginator<int, int>
     */
    public function search(SearchQuery $query, int $page, int $perPage): LengthAwarePaginator;
}
