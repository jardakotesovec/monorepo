<?php

namespace Pkp\Core\Website;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\View\View;
use Pkp\Core\Events\HeadComposing;
use Pkp\Core\Models\Site;
use Pkp\Core\Plugins\PluginFiles;
use Pkp\Core\Support\CurrentContext;

/** Completes the head of a page with what is the same for all, and asks the plugins. */
final readonly class HeadComposer
{
    public const string VIEW = 'components.layout.head';

    public function __construct(
        private CurrentContext $context,
        private Request $request,
        private PageLanguages $languages,
        private Themes $themes,
        private PluginFiles $files,
        private OptionalParts $parts,
    ) {}

    public function compose(View $view): void
    {
        $head = $view->getData()['head'];
        assert($head instanceof Head);

        $context = $this->context->get();
        $owner = $context ?? Site::current();
        $theme = $this->themes->of($owner);

        if ($context?->enabled === false) {
            $head->noIndex();
        }

        $event = new HeadComposing($head, $context, $this->request->route()?->getName());

        // One by one, so that the page has what the others add if one fails.
        foreach (Event::getListeners(HeadComposing::class) as $listener) {
            $this->parts->attempt(fn () => $listener(HeadComposing::class, [$event]));
        }

        $address = $head->canonical ?? fn () => url($this->request->path());

        $view->with([
            'canonical' => $address(),
            'languages' => $head->isIndexed && count($owner->locales()) > 1 ? $this->languages->of($owner, $address) : [],
            // For readers of other languages: the page chooses the best one.
            'anyLanguage' => app('url')->forAnyLanguage($address),
            'customHeaders' => $context?->custom_headers->best(),
            'cssVariables' => $theme->cssVariables($head->cssVariables),
            'styles' => $this->files->siteStyles($theme),
            'scripts' => $this->files->siteScripts($theme),
        ]);
    }
}
