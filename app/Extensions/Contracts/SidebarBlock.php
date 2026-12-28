<?php

namespace App\Extensions\Contracts;

use App\Models\Journal;
use App\Models\Site;
use App\Models\User;

/** Something on all public pages. Eidos shows it at the bottom. */
interface SidebarBlock extends Block
{
    /** @return array<string, mixed>|null the variables of the view, or null if there is nothing to show */
    public function data(Journal|Site $owner, ?User $reader): ?array;
}
