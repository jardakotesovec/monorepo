<?php

namespace Pkp\Core\Extensions\Contracts;

use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;

/** Something on the home page of a context or of the site. */
interface HomepageBlock extends Block
{
    public function isFor(Context|Site $owner): bool;

    /** @return array<string, mixed>|null the variables of the view, or null if there is nothing to show */
    public function data(Context|Site $owner): ?array;
}
