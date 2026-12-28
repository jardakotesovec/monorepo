<?php

namespace App\Website\Blocks\Homepage;

use App\Extensions\Contracts\HomepageBlock;
use App\Files\PublicFiles;
use App\Models\Journal;
use App\Models\Site;
use App\Support\CurrentJournal;
use App\Website\Menu;
use App\Website\Themes;
use Illuminate\Http\Request;

/** What the journal or the site is about, with a menu next to it. */
final readonly class AboutBlock implements HomepageBlock
{
    public function __construct(
        private Themes $themes,
        private Menu $menu,
        private PublicFiles $files,
        private Request $request,
        private CurrentJournal $journal,
    ) {}

    public function key(): string
    {
        return 'homepage-blocks.about';
    }

    public function title(): string
    {
        return __('plugins.themes.eidos.option.homepageBlocks.'.($this->journal->get() === null ? 'aboutSite' : 'aboutContext'));
    }

    public function view(): string
    {
        return 'components.homepage-blocks.about';
    }

    public function isFor(Journal|Site $owner): bool
    {
        return true;
    }

    public function data(Journal|Site $owner): ?array
    {
        $text = match (true) {
            $owner instanceof Site => $owner->about,
            $owner->additional_home_content->isEmpty() => $owner->description,
            default => $owner->additional_home_content,
        };
        $menu = $this->menu->in('homepage', $owner, $this->request->user());
        // The header does not show the image then.
        $image = $owner instanceof Journal && $this->themes->of($owner)->option('homepage_image_position') === 'none'
            ? $this->files->describe($owner, $owner->homepage_image->best())
            : null;

        return $text->isEmpty() && $menu === [] && $image === null ? null : ['text' => $text, 'menu' => $menu, 'image' => $image];
    }
}
