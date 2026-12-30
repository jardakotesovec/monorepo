<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Site\UpdateSite;
use Pkp\Core\Files\WebsiteFiles;
use Pkp\Core\Http\Requests\UpdateSiteRequest;
use Pkp\Core\Http\Resources\SiteResource;
use Pkp\Core\Models\Site;

/** The settings of the whole installation. */
final class SiteController
{
    public function show(): SiteResource
    {
        return new SiteResource(Site::current());
    }

    public function update(UpdateSiteRequest $request, UpdateSite $update, WebsiteFiles $files): SiteResource
    {
        $site = Site::current();
        DB::transaction(fn () => $update->handle($site, $files->take($site, $request->changes(), $request->user())));

        return new SiteResource($site);
    }
}
