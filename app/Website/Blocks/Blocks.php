<?php

namespace App\Website\Blocks;

use App\Extensions\Contracts\ArticleBlock;
use App\Extensions\Contracts\Block;
use App\Extensions\Contracts\HomepageBlock;
use App\Extensions\Contracts\SidebarBlock;
use App\Extensions\Extensions;
use App\Models\Journal;
use App\Models\Site;
use App\Models\User;
use App\Queries\ArticlePage;
use Closure;

/**
 * The blocks that can be chosen, and those that were. Only the chosen ones are
 * loaded. A key that nobody knows, such as that of a plugin that is switched
 * off, is skipped.
 */
final readonly class Blocks
{
    public function __construct(private Extensions $extensions, private CustomBlocks $customBlocks) {}

    /** @return array<string, string> titles by key */
    public function homepageChoices(Journal|Site $owner): array
    {
        return $this->titles(array_filter(
            $this->extensions->all(HomepageBlock::class),
            fn (HomepageBlock $block) => $block->isFor($owner),
        ));
    }

    /** @return array<string, string> titles by key */
    public function articleChoices(): array
    {
        return $this->titles($this->extensions->all(ArticleBlock::class));
    }

    /** @return array<string, string> titles by key */
    public function sidebarChoices(Journal|Site $owner): array
    {
        return $this->titles($this->sidebarBlocks($owner));
    }

    /**
     * @param  list<string>  $keys
     * @return list<ShownBlock>
     */
    public function homepage(array $keys, Journal|Site $owner): array
    {
        return $this->show(
            array_filter($this->extensions->all(HomepageBlock::class), fn (HomepageBlock $block) => $block->isFor($owner)),
            $keys,
            fn (HomepageBlock $block) => $block->data($owner),
        );
    }

    /**
     * @param  list<string>  $keys
     * @return list<ShownBlock>
     */
    public function article(array $keys, ArticlePage $article): array
    {
        return $this->show($this->extensions->all(ArticleBlock::class), $keys, fn (ArticleBlock $block) => $block->data($article));
    }

    /** @return list<ShownBlock> */
    public function sidebar(Journal|Site $owner, ?User $reader): array
    {
        return $owner->sidebar === [] ? [] : $this->show(
            $this->sidebarBlocks($owner),
            // Names of blocks were compared without regard to case before.
            array_map(strtolower(...), $owner->sidebar),
            fn (SidebarBlock $block) => $block->data($owner, $reader),
        );
    }

    /** @return list<SidebarBlock> */
    private function sidebarBlocks(Journal|Site $owner): array
    {
        return [...$this->extensions->all(SidebarBlock::class), ...$this->customBlocks->of($owner)];
    }

    /**
     * @param  array<Block>  $blocks
     * @return array<string, string>
     */
    private function titles(array $blocks): array
    {
        return collect($blocks)->mapWithKeys(fn (Block $block) => [$block->key() => $block->title()])->all();
    }

    /**
     * @template T of Block
     *
     * @param  array<T>  $blocks
     * @param  list<string>  $keys
     * @param  Closure(T): (array<string, mixed>|null)  $data
     * @return list<ShownBlock>
     */
    private function show(array $blocks, array $keys, Closure $data): array
    {
        $byKey = collect($blocks)->keyBy(fn (Block $block) => $block->key());
        $shown = [];

        foreach (array_unique($keys) as $key) {
            $block = $byKey->get($key);
            $variables = $block === null ? null : $data($block);

            if ($variables !== null) {
                $shown[] = new ShownBlock($key, $block->view(), $variables);
            }
        }

        return $shown;
    }
}
