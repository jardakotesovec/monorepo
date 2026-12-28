<?php

namespace App\Events;

use App\Models\Publication;
use App\Publications\ProblemList;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Somebody changes the metadata of an article that was submitted already. The version is as it would be, but not saved.
 * It is not saved if there are problems of properties that are in the request, or problems that it did not have
 * before: listeners are asked about both. Drafts can be incomplete.
 */
final readonly class CheckingMetadata
{
    use Dispatchable;

    public function __construct(public Publication $publication, public ProblemList $problems) {}
}
