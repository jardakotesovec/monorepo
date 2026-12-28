<?php

namespace App\Http\Requests\Concerns;

use App\Models\Journal;
use App\Models\Site;
use App\Support\CurrentJournal;

/** For what a journal and the site have alike. */
trait KnowsOwner
{
    protected function owner(): Journal|Site
    {
        return app(CurrentJournal::class)->get() ?? Site::current();
    }
}
