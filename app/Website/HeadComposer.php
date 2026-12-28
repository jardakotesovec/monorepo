<?php

namespace App\Website;

use App\Events\HeadComposing;
use App\Models\Site;
use App\Plugins\PluginFiles;
use App\Support\CurrentJournal;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Completes the head of a page with what is the same for all, and asks the plugins. */
final readonly class HeadComposer
{
    public const string VIEW = 'components.layout.head';

    public function __construct(
        private CurrentJournal $journal,
        private Request $request,
        private PageLanguages $languages,
        private Themes $themes,
        private PluginFiles $files,
    ) {}

    public function compose(View $view): void
    {
        $head = $view->getData()['head'];
        assert($head instanceof Head);

        $journal = $this->journal->get();
        $owner = $journal ?? Site::current();
        $theme = $this->themes->of($owner);

        if ($journal?->enabled === false) {
            $head->noIndex();
        }

        HeadComposing::dispatch($head, $journal, $this->request->route()?->getName());

        $address = $head->canonical ?? fn () => url($this->request->path());

        $view->with([
            'canonical' => $address(),
            'languages' => $head->isIndexed && count($owner->locales()) > 1 ? $this->languages->of($owner, $address) : [],
            // For readers of other languages: the page chooses the best one.
            'anyLanguage' => app('url')->forAnyLanguage($address),
            'customHeaders' => $journal?->custom_headers->best(),
            'cssVariables' => $theme->cssVariables($head->cssVariables),
            'styles' => $this->files->siteStyles($theme),
            'scripts' => $this->files->siteScripts($theme),
        ]);
    }
}
