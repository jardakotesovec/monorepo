<?php

namespace Pkp\Core\Queries;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/**
 * Filters of an application for the lists of submissions, beside sections, categories and editors. Here there are none.
 * An application that has some binds a class of its own in its TopicServiceProvider. Filters of plugins are a SubmissionFilter.
 */
class FurtherFilters
{
    /** @return array<string, list<mixed>> rules for lists of ids, by name in the API */
    public function rules(Context $context): array
    {
        return [];
    }

    /** @return array<string, iterable<array{id: int, label: string}>> what there is to choose from */
    public function options(User $user, Context $context): array
    {
        return [];
    }

    /**
     * @param  Builder<Submission>  $query
     * @param  array<string, mixed>  $filters
     */
    public function apply(Builder $query, array $filters): void {}
}
