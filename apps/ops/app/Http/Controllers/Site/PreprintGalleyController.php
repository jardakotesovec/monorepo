<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Site\Concerns\FindsPreprints;
use App\Website\HtmlGalley;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Localization\Dates;
use Pkp\Core\Models\Context as Server;
use Pkp\Core\Website\FileViewers;
use Pkp\Core\Website\Head;

/** The full text of a preprint: in a page around it, on another site, or as a download. */
final readonly class PreprintGalleyController
{
    use FindsPreprints;

    public function __construct(private FileViewers $viewers) {}

    public function show(Request $request, Server $server): View|RedirectResponse
    {
        $publication = $this->findPreprint($request, $server);
        $galley = $this->findGalley($request, $publication);

        if ($redirect = $this->redirectToAddress($request, $publication, $galley)) {
            return $redirect;
        }

        if ($galley->isRemote()) {
            return redirect()->away($galley->remote_url);
        }

        $viewer = $this->viewers->for($galley->submissionFile->file->mimetype);

        if ($viewer === null) {
            return redirect()->to($galley->downloadUrl());
        }

        $current = $publication->submission->currentPublication;
        $isOutdated = $publication->isPublished() && $current?->isPublished() && ! $publication->is($current);

        return view($viewer->view(), [
            'galley' => $galley,
            // Search engines read the page of the preprint, which leads here.
            'head' => Head::page(HtmlGalley::titleOf($galley))->noIndex(),
            'title' => $publication->fullTitle(),
            'backUrl' => $publication->url(),
            'downloadUrl' => $galley->downloadUrl(),
            'fileUrl' => $galley->downloadUrl(inline: true),
            'notice' => $isOutdated ? __('submission.outdatedVersion', [
                'datePublished' => Dates::long($publication->date_published, $server),
                'urlRecentVersion' => $current->url(),
            ]) : null,
        ]);
    }
}
