<?php

namespace Tests;

use App\Extensions\Contracts\ScreeningRule;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/** A rule as a plugin could have it. */
final class RefusesLongTitles implements ScreeningRule
{
    public function title(): string
    {
        return 'Short titles';
    }

    public function description(): string
    {
        return 'Only preprints with a title of up to 20 letters are posted without a moderator.';
    }

    public function problem(User $author, Submission $submission): ?string
    {
        return mb_strlen($submission->currentPublication->title->best()) > 20 ? 'A moderator has to look at the title.' : null;
    }
}
