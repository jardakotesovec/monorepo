<?php

namespace Pkp\Core\Http\Requests\Concerns;

use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Support\CurrentContext;

/** For what a context and the site have alike. */
trait KnowsOwner
{
    protected function owner(): Context|Site
    {
        return app(CurrentContext::class)->get() ?? Site::current();
    }
}
