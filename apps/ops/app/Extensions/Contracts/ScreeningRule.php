<?php

namespace App\Extensions\Contracts;

use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/**
 * Something that has to be true before authors post by themselves, on servers that let them. Where a rule objects, a moderator
 * can still post the preprint.
 */
interface ScreeningRule
{
    /** For managers, short. */
    public function title(): string;

    /** For managers: whom it lets post. */
    public function description(): string;

    /** Why this author cannot post it, in a sentence that the author reads, with HTML. Null if nothing is wrong. */
    public function problem(User $author, Submission $submission): ?string;
}
