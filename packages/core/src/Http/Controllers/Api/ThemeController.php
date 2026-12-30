<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Pkp\Core\Http\Requests\ChooseThemeRequest;
use Pkp\Core\Http\Resources\ThemeResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Plugins\Manifest;
use Pkp\Core\Website\Themes;

/** How the website of the context, or of the site, looks. The options of the theme are its settings, see plugins/{plugin}/settings. */
final readonly class ThemeController
{
    public function __construct(private Themes $themes) {}

    public function index(Context|Site $owner): AnonymousResourceCollection
    {
        return ThemeResource::collection(array_map(
            fn (Manifest $theme) => new ThemeResource($theme, $this->themes->of($owner)->manifest),
            $this->themes->all(),
        ));
    }

    /** Answers with the whole list. */
    public function update(ChooseThemeRequest $request, Context|Site $owner): AnonymousResourceCollection
    {
        $owner->update(['theme_plugin_path' => $request->validated('name')]);

        return $this->index($owner);
    }
}
