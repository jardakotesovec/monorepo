<?php

namespace Pkp\Core\Website\Blocks\Homepage;

use Illuminate\Http\Request;
use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Website\Menu;

/** What the context or the site is about, with a menu next to it and the picture of the home page. */
final readonly class AboutBlock implements HomepageBlock
{
    public function __construct(
        private Menu $menu,
        private PublicFiles $files,
        private Request $request,
        private CurrentContext $context,
    ) {}

    public function key(): string
    {
        return 'homepage-blocks.about';
    }

    public function title(): string
    {
        return __('site.homeBlock.'.($this->context->get() === null ? 'aboutSite' : 'aboutContext'));
    }

    public function view(): string
    {
        return 'components.homepage-blocks.about';
    }

    public function isFor(Context|Site $owner): bool
    {
        return true;
    }

    public function data(Context|Site $owner): ?array
    {
        $text = match (true) {
            $owner instanceof Site => $owner->about,
            $owner->additional_home_content->isEmpty() => $owner->description,
            default => $owner->additional_home_content,
        };
        $menu = $this->menu->in('homepage', $owner, $this->request->user());
        $image = $owner instanceof Context ? $this->files->describe($owner, $owner->homepage_image->best()) : null;

        return $text->isEmpty() && $menu === [] && $image === null ? null : ['text' => $text, 'menu' => $menu, 'image' => $image];
    }
}
