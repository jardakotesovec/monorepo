<?php

namespace App\Http\Controllers\Site;

use App\Models\Journal;
use App\Website\Head;
use Illuminate\Contracts\View\View;

/** Texts for some of the people who use a journal. */
final readonly class InformationController
{
    /** @param string $page as in the address */
    public function __invoke(Journal $journal, string $page): View
    {
        [$title, $text] = match ($page) {
            'readers' => ['navigation.infoForReaders.long', $journal->reader_information],
            'authors' => ['navigation.infoForAuthors.long', $journal->author_information],
            'librarians' => ['navigation.infoForLibrarians.long', $journal->librarian_information],
            'competingInterestGuidelines' => ['navigation.competingInterestGuidelines', $journal->competing_interests],
            'sampleCopyrightWording' => ['manager.setup.copyrightNotice', __('manager.setup.copyrightNotice.sample')],
            default => abort(404),
        };
        // Without a text there is nothing to tell, and the menus do not lead here.
        abort_if(trim((string) $text) === '', 404);

        return view('pages.text', [
            'head' => Head::page(__($title))->description($text),
            'title' => __($title),
            'text' => $text,
            'editLink' => str_starts_with($title, 'navigation.infoFor') ? 'website#setup/information' : null,
        ]);
    }
}
