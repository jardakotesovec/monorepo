<?php

namespace Pkp\Core\Website\Blocks;

use Closure;
use Pkp\Core\Extensions\Contracts\Block;
use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Extensions\Contracts\SidebarBlock;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Website\OptionalParts;

/**
 * The blocks that can be chosen, and those that were. Only the chosen ones are
 * loaded. A key that nobody knows, such as that of a plugin that is switched
 * off, is skipped.
 */
final readonly class Blocks
{
    public function __construct(private Extensions $extensions, private CustomBlocks $customBlocks, private OptionalParts $parts) {}

    /** @return array<string, string> titles by key */
    public function homepageChoices(Context|Site $owner): array
    {
        return $this->titles(array_filter(
            $this->extensions->all(HomepageBlock::class),
            fn (HomepageBlock $block) => $block->isFor($owner),
        ));
    }

    /** @return array<string, string> titles by key */
    public function sidebarChoices(Context|Site $owner): array
    {
        return $this->titles($this->sidebarBlocks($owner));
    }

    /**
     * @param  list<string>  $keys
     * @return list<ShownBlock>
     */
    public function homepage(array $keys, Context|Site $owner): array
    {
        return $this->show(
            $this->extensions->all(HomepageBlock::class),
            $keys,
            fn (HomepageBlock $block) => $block->isFor($owner) ? $block->data($owner) : null,
        );
    }

    /** @return list<ShownBlock> */
    public function sidebar(Context|Site $owner, ?User $reader): array
    {
        return $owner->sidebar === [] ? [] : $this->show(
            $this->sidebarBlocks($owner),
            // Names of blocks were compared without regard to case before.
            array_map(strtolower(...), $owner->sidebar),
            fn (SidebarBlock $block) => $block->data($owner, $reader),
        );
    }

    /** @return list<SidebarBlock> */
    private function sidebarBlocks(Context|Site $owner): array
    {
        return [...$this->extensions->all(SidebarBlock::class), ...$this->customBlocks->of($owner)];
    }

    /**
     * @param  array<Block>  $blocks
     * @return array<string, string>
     */
    public function titles(array $blocks): array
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
    public function show(array $blocks, array $keys, Closure $data): array
    {
        $byKey = collect($blocks)->keyBy(fn (Block $block) => $block->key());
        $shown = [];

        foreach (array_unique($keys) as $key) {
            $block = $byKey->get($key);
            $shown[] = $block === null ? null : $this->parts->attempt(function () use ($key, $block, $data) {
                $variables = $data($block);

                return $variables === null ? null : new ShownBlock($key, $block->view(), $variables);
            });
        }

        return array_values(array_filter($shown));
    }
}
