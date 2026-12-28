<?php

namespace App\Http\Controllers\Api;

use App\Actions\Site\UpdateSite;
use App\Files\WebsiteFiles;
use App\Http\Requests\UpdateSiteRequest;
use App\Http\Resources\SiteResource;
use App\Models\Site;
use Illuminate\Support\Facades\DB;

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
