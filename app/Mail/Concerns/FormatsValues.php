<?php

namespace App\Mail\Concerns;

use App\Localization\Dates;
use App\Models\Journal;
use Carbon\CarbonInterface;

/** Addresses and dates as they appear in an email, in its language. */
trait FormatsValues
{
    abstract protected function journal(): ?Journal;

    /** @param array<string, mixed> $query */
    protected function page(string $path = '', array $query = []): string
    {
        return url(trim("{$this->journal()?->path}/$path", '/')).($query === [] ? '' : '?'.http_build_query($query));
    }

    protected function shortDate(?CarbonInterface $date): ?string
    {
        return $date === null ? null : Dates::short($date, $this->journal());
    }

    protected function longDate(?CarbonInterface $date): ?string
    {
        return $date === null ? null : Dates::long($date, $this->journal());
    }

    /** @param iterable<string> $names */
    protected function enumerate(iterable $names): string
    {
        return collect($names)->filter()->implode(__('common.commaListSeparator'));
    }
}
