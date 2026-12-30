<?php

namespace Pkp\Core\Tests;

use PHPUnit\Framework\Attributes\TestWith;
use Pkp\Core\Plugins\Manifest;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Testing\TestCase;

/** Which plugins an application loads, with those of tests/fixtures. */
final class PluginManagerTest extends TestCase
{
    public function test_a_plugin_for_another_application_leaves_no_trace(): void
    {
        $plugins = $this->pluginsOf('ops');

        $this->assertSame(['of-all'], array_keys($plugins->all()));
        $this->assertArrayNotHasKey('of-books', $plugins->failures());
        $this->assertFalse(class_exists('OfBooks\\OfBooksPlugin'));
        $this->assertFalse(app('translator')->has('plugins.ofBooks.title'));
        $this->assertStringNotContainsString('of-books', implode(app('migrator')->paths()));
    }

    public function test_it_is_there_for_its_own(): void
    {
        $plugins = $this->pluginsOf('omp');

        $this->assertTrue($plugins->works('of-books'));
        $this->assertSame('Of books', __($plugins->find('of-books')->title));
        $this->assertStringContainsString('of-books', implode(app('migrator')->paths()));
    }

    #[TestWith(['ojs', 'TwoFaces\\Ojs\\TwoFacesPlugin'])]
    #[TestWith(['omp', 'TwoFaces\\Omp\\TwoFacesPlugin'])]
    public function test_a_plugin_can_have_a_provider_for_each_application(string $product, string $provider): void
    {
        $this->assertSame($provider, $this->pluginsOf($product)->provider('two-faces')::class);
    }

    #[TestWith(['ojs', 'For every work'])]
    #[TestWith(['omp', 'For every book'])]
    public function test_a_plugin_can_have_words_for_each_application(string $product, string $about): void
    {
        $plugin = $this->pluginsOf($product)->find('two-faces');

        $this->assertSame('Two faces', __($plugin->title));
        $this->assertSame($about, __($plugin->description));
        $this->assertCount($product === 'omp' ? 2 : 1, $plugin->messages());
    }

    public function test_a_plugin_that_does_not_say_for_whom_it_is_is_reported(): void
    {
        $plugins = $this->pluginsOf('ojs');

        $this->assertNull($plugins->find('undecided'));
        $this->assertStringContainsString('"apps"', $plugins->failures()['undecided']);
    }

    public function test_a_plugin_json_that_cannot_be_read_is_named_with_the_reason(): void
    {
        $plugins = $this->pluginsOf('omp');

        $this->assertSame(['no-json', 'undecided', 'wrong-type'], $plugins->unreadable());
        $this->assertStringContainsString('is not valid JSON: Syntax error', $plugins->failures()['no-json']);
        $this->assertStringContainsString('"siteWide" has to be true or false', $plugins->failures()['wrong-type']);
    }

    #[TestWith([[], true])]
    #[TestWith([['4.0'], true])]
    #[TestWith([['3.9', '4.0.1'], true])]
    #[TestWith([['4'], true])]
    #[TestWith([['4.1'], false])]
    #[TestWith([['4.0.10'], false])]
    public function test_a_plugin_can_say_with_which_versions_it_was_tried(array $compatible, bool $isTried): void
    {
        $file = tempnam(sys_get_temp_dir(), 'plugin');
        file_put_contents($file, json_encode(['name' => 'moss', 'version' => '1.0.0', 'title' => 'Moss', 'apps' => ['ojs'], 'namespace' => 'Moss\\', 'provider' => 'MossPlugin', 'compatible' => $compatible]));
        $plugin = Manifest::fromFile($file, 'ojs');
        unlink($file);

        $this->assertSame($isTried, $plugin->isTriedWith('4.0.1'));
    }

    /** So a server can have a newer one than the application brought along. */
    public function test_with_equal_names_the_last_directory_wins(): void
    {
        $plugins = new PluginManager($this->app, 'ojs', __DIR__.'/fixtures/plugins', __DIR__.'/fixtures/newer-plugins');

        $this->assertSame('2.0.0', $plugins->find('of-all')->version);
    }

    private function pluginsOf(string $product): PluginManager
    {
        $plugins = new PluginManager($this->app, $product, __DIR__.'/fixtures/plugins');
        $plugins->registerProviders();

        return $plugins;
    }
}
