<?php

namespace Pkp\Core\Website\Blocks;

use Illuminate\Support\Str;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Plugins\PluginSettingsStore;
use Pkp\Core\Support\Localized;

/**
 * Blocks for the sidebar that managers write themselves. They are kept in the
 * table and under the names of the plugin that had them in version 3.
 */
final readonly class CustomBlocks
{
    private const string LIST = 'customblockmanagerplugin';

    public function __construct(private PluginSettingsStore $store) {}

    /** @return list<CustomBlock> */
    public function of(Context|Site $owner): array
    {
        return array_map(function (string $key) use ($owner): CustomBlock {
            $stored = $this->store->all($key, $this->id($owner));

            return new CustomBlock(
                $key,
                $this->texts($stored['blockTitle'] ?? null),
                $this->texts($stored['blockContent'] ?? null),
                (bool) ($stored['showName'] ?? false),
            );
        }, $this->keys($owner));
    }

    public function find(Context|Site $owner, string $key): ?CustomBlock
    {
        return array_find($this->of($owner), fn (CustomBlock $block) => $block->key === $key);
    }

    /** A new block with a key of its own. */
    public function make(Localized $title, Localized $content, bool $showTitle): CustomBlock
    {
        return new CustomBlock('custom-'.Str::lower(Str::random(10)), $title, $content, $showTitle);
    }

    public function save(Context|Site $owner, CustomBlock $block): void
    {
        $this->store->write($block->key, $this->id($owner), [
            'enabled' => '1',
            'blockTitle' => $this->json($block->title->all()),
            'blockContent' => $this->json($block->content->all()),
            'showName' => $block->showTitle ? '1' : '0',
        ]);
        $this->writeKeys($owner, array_unique([...$this->keys($owner), $block->key]));
    }

    /** Also from its place in the sidebar. */
    public function delete(Context|Site $owner, CustomBlock $block): void
    {
        $this->store->write($block->key, $this->id($owner), array_fill_keys(array_keys($this->store->all($block->key, $this->id($owner))), null));
        $this->writeKeys($owner, array_diff($this->keys($owner), [$block->key]));

        $owner->sidebar = array_values(array_filter($owner->sidebar, fn (string $key) => strtolower($key) !== $block->key));
        $owner->save();
    }

    /** @return list<string> */
    private function keys(Context|Site $owner): array
    {
        $stored = $this->store->all(self::LIST, $this->id($owner))['blocks'] ?? '';

        return array_values(array_unique(array_map(strtolower(...), array_filter((array) json_decode($stored, true), is_string(...)))));
    }

    /** @param array<string> $keys */
    private function writeKeys(Context|Site $owner, array $keys): void
    {
        $this->store->write(self::LIST, $this->id($owner), ['blocks' => $this->json(array_values($keys))]);
    }

    private function texts(?string $stored): Localized
    {
        return new Localized((array) json_decode($stored ?? '', true));
    }

    /** @param array<array-key, mixed> $value */
    private function json(array $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    private function id(Context|Site $owner): ?int
    {
        return $owner instanceof Context ? $owner->id : null;
    }
}
