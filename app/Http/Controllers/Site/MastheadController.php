<?php

namespace App\Http\Controllers\Site;

use App\Models\Journal;
use App\Queries\Masthead;
use App\Website\Head;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Who makes the journal, and who did earlier. A journal can have a text of its
 * own instead of the lists.
 */
final readonly class MastheadController
{
    public function __construct(private Masthead $masthead) {}

    public function current(Journal $journal): View
    {
        $year = now()->year - 1;

        return view('pages.masthead', [
            'head' => Head::page(__('common.editorialMasthead')),
            'roles' => $journal->enable_enrollment_masthead ? $this->masthead->current($journal) : collect(),
            'reviewers' => $journal->enable_enrollment_masthead && $journal->enable_enrollment_masthead_reviewers ? $this->masthead->reviewers($journal, $year) : collect(),
            'reviewersOf' => $year,
            'text' => $journal->enable_enrollment_masthead ? null : $journal->editorial_history,
            'historyUrl' => $journal->enable_enrollment_masthead ? url("$journal->path/about/editorialHistory") : null,
        ]);
    }

    public function history(Journal $journal): View|RedirectResponse
    {
        if (! $journal->enable_enrollment_masthead) {
            return $this->moved($journal);
        }

        return view('pages.masthead-history', [
            'head' => Head::page(__('common.editorialHistory'))->description(__('common.editorialHistory.page.description')),
            'roles' => $this->masthead->history($journal),
            'text' => $journal->editorial_history,
        ]);
    }

    public function moved(Journal $journal): RedirectResponse
    {
        return redirect()->to(url("$journal->path/about/editorialMasthead"));
    }
}
