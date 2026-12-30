<?php

namespace Pkp\Core\Mail\Concerns;

use Carbon\CarbonInterface;
use Pkp\Core\Localization\Dates;
use Pkp\Core\Models\Context;

/** Addresses and dates as they appear in an email, in its language. */
trait FormatsValues
{
    abstract protected function context(): ?Context;

    /** @param array<string, mixed> $query */
    protected function page(string $path = '', array $query = []): string
    {
        return url(trim("{$this->context()?->path}/$path", '/')).($query === [] ? '' : '?'.http_build_query($query));
    }

    protected function shortDate(?CarbonInterface $date): ?string
    {
        return $date === null ? null : Dates::short($date, $this->context());
    }

    protected function longDate(?CarbonInterface $date): ?string
    {
        return $date === null ? null : Dates::long($date, $this->context());
    }

    /** @param iterable<string> $names */
    protected function enumerate(iterable $names): string
    {
        return collect($names)->filter()->implode(__('common.commaListSeparator'));
    }
}
