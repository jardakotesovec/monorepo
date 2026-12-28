<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The site has no profile of its own: opens the one in a journal of the user, or else in the first journal. */
final class ProfileRedirectController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $journals = Journal::query()->orderBy('seq')->orderBy('journal_id')->get()->filter(fn (Journal $journal) => $request->user()->can('view', $journal));
        $journal = $journals->first(fn (Journal $journal) => $request->user()->accessIn($journal)->roles !== []) ?? $journals->first() ?? abort(404);

        return redirect("$journal->path/user/profile");
    }
}
