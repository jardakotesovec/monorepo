<?php

namespace Pkp\Core\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;

/** A model that belongs to a context, or to the site if it has none. */
trait OfContextOrSite
{
    #[Scope]
    protected function ofOwner(Builder $query, Context|Site $owner): void
    {
        $query->where($this->context()->getForeignKeyName(), $owner instanceof Context ? $owner->id : null);
    }

    /** A new one of this owner, not saved yet. */
    public static function newFor(Context|Site $owner): static
    {
        $model = new static;
        $model->context()->associate($owner instanceof Context ? $owner : null);

        return $model;
    }

    public function owner(): Context|Site
    {
        return $this->context ?? Site::current();
    }
}
