<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Contexts\UpdateContext;
use Pkp\Core\Context\SettingsGroup;
use Pkp\Core\Files\WebsiteFiles;
use Pkp\Core\Http\Requests\UpdateContextSettingsRequest;
use Pkp\Core\Http\Resources\ContextSettingsResource;
use Pkp\Core\Models\Context;

/** The settings of a context in groups: masthead, contact, review … */
final class ContextSettingsController
{
    public function show(Context $context, SettingsGroup $group): ContextSettingsResource
    {
        return new ContextSettingsResource($context, $group);
    }

    public function update(
        UpdateContextSettingsRequest $request,
        Context $context,
        SettingsGroup $group,
        UpdateContext $update,
        WebsiteFiles $files,
    ): ContextSettingsResource {
        DB::transaction(fn () => $update->handle($context, $files->take($context, $request->changes(), $request->user())));

        return new ContextSettingsResource($context, $group);
    }
}
