<?php

namespace App\Http\Controllers\Site;

use App\Events\ContentViewed;
use App\Http\Controllers\Site\Concerns\FindsPreprints;
use App\Queries\Preprints;
use App\Website\PreprintHead;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Context as Server;
use Pkp\Core\Queries\DownloadsByMonth;
use Pkp\Core\Routing\Page;
use Pkp\Core\Website\Blocks\WorkBlocks;
use Pkp\Core\Website\Themes;
use Pkp\Galleys\Galley;

/** The page of a preprint: abstract, galleys, metadata and its versions. */
final readonly class PreprintController
{
    use FindsPreprints;

    public function __construct(
        private Preprints $preprints,
        private DownloadsByMonth $downloads,
        private WorkBlocks $blocks,
        private Themes $themes,
        private PublicFiles $pictures,
        private PreprintHead $head,
    ) {}

    public function show(Request $request, Server $server): View|RedirectResponse
    {
        $publication = $this->findPreprint($request, $server);

        if ($redirect = $this->redirectToAddress($request, $publication)) {
            return $redirect;
        }

        $preprint = $this->preprints->page($publication);
        event(ContentViewed::preprint($server, $publication));
        $contents = $this->themes->of($server)->contents();
        [$supplementaryGalleys, $galleys] = $publication->galleys->filter(fn (Galley $galley) => $galley->isListed())->partition(fn (Galley $galley) => $galley->isSupplementary());

        return view('pages.preprint', [
            'head' => $this->head->of($preprint),
            'context' => $server,
            'preprint' => $preprint,
            'publication' => $publication,
            'cover' => $this->pictures->describe($server, $publication->cover()),
            'galleys' => $galleys,
            'supplementaryGalleys' => $supplementaryGalleys,
            'downloads' => $contents->showsUsage && $preprint->firstPublished !== null
                ? $this->downloads->of($preprint->submission, $preprint->firstPublished)
                : null,
            'sidebar' => $this->blocks->of($contents->sidebarMetadata, $preprint),
            'isPreview' => ! $publication->isPublished(),
            'workflowUrl' => Page::workflow($preprint->submission, $request->user()),
        ]);
    }
}
