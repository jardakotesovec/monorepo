<?php

namespace Pkp\Core\Extensions\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/**
 * One more filter for the lists of submissions, those of the editors and those of authors with their own. Reviewers do
 * not have it, as it could tell them who the authors are. The form shows it, the address and the API have it with the
 * name of the plugin in front: `?funding:funder[]=moss`.
 */
interface SubmissionFilter
{
    /** In camelCase. Addresses with it are bookmarked, so never change it. */
    public function name(): string;

    /** For people. */
    public function label(): string;

    /**
     * What can be chosen. Whoever gets no choices cannot use the filter, e.g. authors who must not find out by it what
     * the editors know of their submissions.
     *
     * @return array<array-key, string> texts by value
     */
    public function options(User $user, Context $context): array;

    /**
     * @param  Builder<Submission>  $submissions
     * @param  non-empty-list<string>  $values  one of them has to be true
     */
    public function apply(Builder $submissions, array $values): void;
}
