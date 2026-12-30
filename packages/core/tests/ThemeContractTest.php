<?php

namespace Pkp\Core\Tests;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Extensions\Contracts\SidebarBlock;
use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Package;
use Pkp\Core\Plugins\Manifest;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;
use Pkp\Core\Website\Themes;

/** A theme without a parent has every view that the application, the core and the plugins ask for. Another one takes them from its parents. */
final class ThemeContractTest extends TestCase
{
    use RefreshDatabase;

    /** What themes and plugins can build their pages with, beside what the core and the applications use already. */
    private const array COMPONENTS = [
        'layout.index', 'layout.basic', 'layout.bare', 'layout.galley', 'layout.system',
        'system.form', 'system.fieldset', 'system.input', 'system.select', 'system.textarea', 'system.checkbox', 'system.buttons', 'system.button', 'system.message',
        'date', 'dialog', 'reveal', 'icons.cite', 'icons.copy', 'metadata-blocks.default',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSite();
    }

    public function test_a_root_has_the_views_that_the_code_names(): void
    {
        $this->assertNothingMissing($this->viewsInCode(...));
    }

    public function test_a_root_has_the_components_that_views_use(): void
    {
        $this->assertNothingMissing(fn (Manifest $root) => array_map(
            fn (string $component) => "components.$component",
            [...self::COMPONENTS, ...$this->componentsIn([...config('view.paths'), ...$this->pluginDirectories('resources/views'), ...app(Themes::class)->current()->views()])],
        ));
    }

    public function test_a_root_can_show_every_block_that_it_offers(): void
    {
        $this->assertNothingMissing(function (Manifest $root) {
            $offered = [...app(Themes::class)->current()->contents()->homeBlocks, ...$this->offeredIn($root)];
            $blocks = app(Extensions::class);

            return array_map(fn (HomepageBlock|SidebarBlock|WorkBlock $block) => $block->view(), [
                ...array_filter($blocks->all(HomepageBlock::class), fn (HomepageBlock $block) => in_array($block->key(), $offered, true)),
                ...$blocks->all(SidebarBlock::class),
                ...$blocks->all(WorkBlock::class),
            ]);
        });
    }

    /** @param callable(Manifest): list<string> $needed names of views, while the website has the theme */
    private function assertNothingMissing(callable $needed): void
    {
        $roots = array_filter(app(Themes::class)->all(), fn (Manifest $theme) => $theme->parent === null);
        $this->assertNotEmpty($roots);

        foreach ($roots as $root) {
            Site::current()->theme_plugin_path = $root->name;
            app(Themes::class)->apply();
            $missing = array_filter(array_unique($needed($root)), fn (string $view) => ! View::exists($view) && ! View::exists("$view.index"));

            $this->assertSame([], array_values($missing), "The theme $root->name");
        }
    }

    /** @return list<string> without those of plugins ("name::view"), which bring them along */
    private function viewsInCode(): array
    {
        $names = [];

        foreach ([app_path(), Package::path('src'), ...$this->pluginDirectories('src')] as $directory) {
            foreach (File::allFiles($directory) as $file) {
                preg_match_all("/(?<![\\w>$])view\\('([\\w.-]+)'/", $file->getContents(), $matches);
                array_push($names, ...$matches[1]);
            }
        }

        return $names;
    }

    /**
     * @param  list<string>  $directories
     * @return list<string>
     */
    private function componentsIn(array $directories): array
    {
        $names = [];

        foreach (array_filter($directories, is_dir(...)) as $directory) {
            foreach (File::allFiles($directory) as $file) {
                $code = preg_replace('/\{\{--.*?--\}\}/s', '', $file->getContents());
                // <x-slot> is of Blade itself, <x-dynamic-component> too. A name with "::" belongs to a plugin.
                preg_match_all('/<x-(?!slot[\s:>]|dynamic-component\b)([\w.-]+)(?![\w.:-])/', $code, $matches);
                array_push($names, ...$matches[1]);
            }
        }

        return $names;
    }

    /** @return list<string> blocks that somebody can choose in the options of the theme */
    private function offeredIn(Manifest $root): array
    {
        return collect(app(Themes::class)->optionsOf($root, new Context))->flatMap(fn ($option) => array_keys($option->options))->map(strval(...))->all();
    }

    /** @return list<string> of those that are not themes */
    private function pluginDirectories(string $directory): array
    {
        return collect(app(PluginManager::class)->all())
            ->reject(fn (Manifest $plugin) => $plugin->isTheme())
            ->map(fn (Manifest $plugin) => $plugin->path($directory))
            ->filter(fn (string $path) => is_dir($path))->values()->all();
    }
}
