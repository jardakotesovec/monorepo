<?php

namespace Tests\Feature\Translation;

use App\Models\Journal;
use Eidos\EidosTheme;
use Symfony\Component\Finder\Finder;
use Tests\RefreshDatabase;
use Tests\TestCase;

/** A page must not show the key of a message. */
final class ViewMessagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_messages_of_the_views_exist(): void
    {
        $missing = [];

        foreach (Finder::create()->files()->name('*.blade.php')->in([resource_path('views'), base_path('plugins/*/resources/views')]) as $file) {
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

        foreach ([Journal::factory()->create(), $this->createSite()] as $owner) {
            foreach (EidosTheme::options($owner) as $field) {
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
