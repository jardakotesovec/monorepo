<?php

namespace App\Extensions\Contracts;

use App\Models\Journal;
use App\Models\Site;

/** Something on the home page of a journal or of the site. */
interface HomepageBlock extends Block
{
    public function isFor(Journal|Site $owner): bool;

    /** @return array<string, mixed>|null the variables of the view, or null if there is nothing to show */
    public function data(Journal|Site $owner): ?array;
}
