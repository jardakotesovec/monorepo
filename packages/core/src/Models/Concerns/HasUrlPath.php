<?php

namespace Pkp\Core\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/** For models that public addresses name by `url_path` or, without one, by id. */
trait HasUrlPath
{
    public function urlId(): string
    {
        return filled($this->url_path) ? $this->url_path : (string) $this->getKey();
    }

    /** A path never consists of digits only, so a number is always an id. */
    #[Scope]
    protected function whereUrlId(Builder $query, string $urlId): void
    {
        ctype_digit($urlId) ? $query->whereKey((int) $urlId) : $query->where('url_path', $urlId);
    }
}
