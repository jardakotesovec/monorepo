<?php

namespace Tests\Feature\Translation;

use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Website\Theme;
use Symfony\Component\Finder\Finder;
use Tests\RefreshDatabase;
use Tests\TestCase;

/** A page must not show the key of a message. */
final class ViewMessagesTest extends TestCase
{
    use RefreshDatabase;

    /** Views of the default theme with messages of a press or a server. DefaultTheme\Tests\PagesTest looks at them there. */
    private const string OF_OTHERS = '#resources/views-o[mp][ps]/#';

    public function test_all_messages_of_the_views_exist(): void
    {
        $missing = [];

        foreach (Finder::create()->files()->name('*.blade.php')->in([resource_path('views'), base_path('../../packages'), base_path('plugins/*/resources/views')])->notPath(self::OF_OTHERS) as $file) {
            preg_match_all('/__\(\s*\'([\w.-]+[\w])\'/', $file->getContents(), $keys);

            foreach (array_unique($keys[1]) as $key) {
                if (! app('translator')->has($key, 'en', false)) {
                    $missing[] = "{$file->getRelativePathname()}: $key";
                }
            }
        }

        $this->assertSame([], $missing);
    }

    public function test_all_messages_of_the_theme_options_exist(): void
    {
        $missing = [];
        $eidos = app(PluginManager::class)->provider('eidos');
        assert($eidos instanceof Theme);

        foreach ([Journal::factory()->create(), $this->createSite()] as $owner) {
            foreach ($eidos->options($owner) as $field) {
                foreach ([$field->label, $field->description, ...array_values($field->options)] as $key) {
                    // The names of blocks are translated already.
                    if ($key !== null && preg_match('/^[\w-]+(\.[\w-]+)+$/', $key) && ! app('translator')->has($key, 'en', false)) {
                        $missing[] = "$field->name: $key";
                    }
                }
            }
        }

        $this->assertSame([], $missing);
    }
}
