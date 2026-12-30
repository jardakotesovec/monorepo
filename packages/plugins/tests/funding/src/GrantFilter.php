<?php

namespace Funding;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Extensions\Contracts\SubmissionFilter;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;

final class GrantFilter implements SubmissionFilter
{
    public function name(): string
    {
        return 'grants';
    }

    public function label(): string
    {
        return __('plugins.funding.grants');
    }

    public function options(User $user, Context $context): array
    {
        return [
            'confirmed' => __('plugins.funding.filter.confirmed'),
            'unconfirmed' => __('plugins.funding.filter.unconfirmed'),
        ];
    }

    /** One of the options is enough, as in the other filters. */
    public function apply(Builder $submissions, array $values): void
    {
        $submissions->whereIn('submissions.submission_id', Grant::query()->select('submission_id')->where(function (Builder $grants) use ($values) {
            foreach ($values as $value) {
                $value === 'confirmed' ? $grants->orWhereNotNull('confirmed_at') : $grants->orWhereNull('confirmed_at');
            }
        }));
    }
}
