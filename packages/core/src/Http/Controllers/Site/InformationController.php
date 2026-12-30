<?php

namespace Pkp\Core\Http\Controllers\Site;

use Illuminate\Contracts\View\View;
use Pkp\Core\Models\Context;
use Pkp\Core\Website\Head;

/** Texts for some of the people who use a context. */
final readonly class InformationController
{
    /** @param string $page as in the address */
    public function __invoke(Context $context, string $page): View
    {
        [$title, $text] = match ($page) {
            'readers' => ['navigation.infoForReaders.long', $context->reader_information],
            'authors' => ['navigation.infoForAuthors.long', $context->author_information],
            'librarians' => ['navigation.infoForLibrarians.long', $context->librarian_information],
            'competingInterestGuidelines' => ['navigation.competingInterestGuidelines', $context->competing_interests],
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
