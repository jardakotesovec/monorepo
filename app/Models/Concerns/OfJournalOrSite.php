<?php

namespace App\Models\Concerns;

use App\Models\Journal;
use App\Models\Site;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/** A model that belongs to a journal, or to the site if it has none. */
trait OfJournalOrSite
{
    #[Scope]
    protected function ofOwner(Builder $query, Journal|Site $owner): void
    {
        $query->where($this->journal()->getForeignKeyName(), $owner instanceof Journal ? $owner->id : null);
    }

    /** A new one of this owner, not saved yet. */
    public static function newFor(Journal|Site $owner): static
    {
        $model = new static;
        $model->journal()->associate($owner instanceof Journal ? $owner : null);

        return $model;
    }

    public function owner(): Journal|Site
    {
        return $this->journal ?? Site::current();
    }
}
