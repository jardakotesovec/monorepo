<?php

namespace Pkp\Core\Website\Blocks\Homepage;

use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;

/** All contexts of the site. */
final readonly class ContextsBlock implements HomepageBlock
{
    public function __construct(private PublicFiles $files) {}

    public function key(): string
    {
        return 'homepage-blocks.contexts';
    }

    public function title(): string
    {
        return __('context.contexts');
    }

    public function view(): string
    {
        return 'components.homepage-blocks.contexts';
    }

    public function isFor(Context|Site $owner): bool
    {
        return $owner instanceof Site;
    }

    public function data(Context|Site $owner): array
    {
        $contexts = Context::query()->where('enabled', true)->orderBy('seq')->orderBy(new Context()->getKeyName())->get();

        return [
            'contexts' => $contexts,
            'thumbnails' => $contexts->mapWithKeys(fn (Context $context) => [$context->id => $this->files->describe($context, $context->context_thumbnail->best())])->all(),
        ];
    }
}
