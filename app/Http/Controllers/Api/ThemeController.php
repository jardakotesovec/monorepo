<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\ChooseThemeRequest;
use App\Http\Resources\ThemeResource;
use App\Models\Journal;
use App\Models\Site;
use App\Plugins\Manifest;
use App\Website\Themes;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** How the website of the journal, or of the site, looks. The options of the theme are its settings, see plugins/{plugin}/settings. */
final readonly class ThemeController
{
    public function __construct(private Themes $themes) {}

    public function index(Journal|Site $owner): AnonymousResourceCollection
    {
        return ThemeResource::collection(array_map(
            fn (Manifest $theme) => new ThemeResource($theme, $this->themes->of($owner)->manifest),
            $this->themes->all(),
        ));
    }

    /** Answers with the whole list. */
    public function update(ChooseThemeRequest $request, Journal|Site $owner): AnonymousResourceCollection
    {
        $owner->update(['theme_plugin_path' => $request->validated('name')]);

        return $this->index($owner);
    }
}
