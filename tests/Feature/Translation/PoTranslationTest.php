<?php

namespace Tests\Feature\Translation;

use App\Translation\PoLoader;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Illuminate\Translation\FileLoader;
use Tests\TestCase;

final class PoTranslationTest extends TestCase
{
    public function test_po_messages_are_available_in_every_language_with_fallback(): void
    {
        $this->assertSame('Title and Abstract', __('submission.titleAndAbstract'));
        $this->assertSame('Titre et résumé', __('submission.titleAndAbstract', locale: 'fr_CA'));
        $this->assertSame('Title and Abstract', __('submission.titleAndAbstract', locale: 'xx'));
        $this->assertSame('no.such.key', __('no.such.key'));
        // Also in submission.po, for all kinds of publications.
        $this->assertSame('Article submitted', __('submission.event.submissionSubmitted'));
    }

    public function test_po_placeholders_are_filled(): void
    {
        $this->app['translator']->addLines(['*.greet' => 'Dear {$name}, about {$title}'], 'en', '*');

        $this->assertSame('Dear {$title}, about Physics', __('greet', ['name' => '{$title}', 'title' => 'Physics']));
    }

    public function test_an_english_sentence_keeps_its_direction_among_arabic_ones(): void
    {
        $this->app['translator']->addLines(['*.done' => 'It is done.', '*.name' => 'A name', '*.since' => '{$count} since {$date}'], 'en', '*');

        $this->assertSame("\u{2066}It is done.\u{2069}", __('done', locale: 'ar'));
        $this->assertSame('A name', __('name', locale: 'ar'));
        $this->assertSame("\u{2066}2 since \u{2068}1 يوليو 2026\u{2069}\u{2069}", __('since', ['count' => 2, 'date' => '1 يوليو 2026'], 'ar'));
        $this->assertSame('It is done.', __('done', locale: 'fr_CA'));
    }

    public function test_framework_messages_still_work(): void
    {
        $this->assertStringContainsString('lowercase', __('validation.lowercase', ['attribute' => 'path']));
    }

    public function test_what_is_said_about_wrong_input_is_in_the_language_of_the_user(): void
    {
        $messages = fn (string $locale) => tap(
            validator(
                ['weeks' => 0, 'path' => str_repeat('a', 9), 'role' => 'king', 'country' => 'cz'],
                ['title' => 'required', 'weeks' => 'integer|min:1', 'path' => 'string|max:8', 'role' => 'in:author,editor', 'country' => 'uppercase'],
            ),
            fn () => app()->setLocale($locale),
        )->errors()->toArray();

        $this->assertSame([
            'title' => ['This field is required.'],
            'weeks' => ['This must be at least 1.'],
            'path' => ['This may not be greater than 8 characters.'],
            'role' => ['This is not a valid option.'],
            'country' => ['The country field must be uppercase.'],
        ], $messages('en'));
        $this->assertSame(['Ce champ est requis.'], $messages('fr_CA')['title']);
    }

    public function test_obsolete_messages_are_left_out(): void
    {
        $directory = sys_get_temp_dir().'/po-'.uniqid();
        File::ensureDirectoryExists("$directory/en");
        file_put_contents("$directory/en/a.po", "msgid \"a.used\"\nmsgstr \"Used\"\n\n#~ msgid \"a.old\"\n#~ msgstr \"Old\"\n");

        try {
            $loader = new PoLoader(new Filesystem, $this->createStub(FileLoader::class), "$directory/cache", true, $directory);
            $this->assertSame(['a.used' => 'Used'], $loader->messages('en'));
        } finally {
            File::deleteDirectory($directory);
        }
    }

    public function test_new_messages_need_a_clear_cache_in_production(): void
    {
        $directory = sys_get_temp_dir().'/po-'.uniqid();
        File::ensureDirectoryExists("$directory/en");

        try {
            $loader = new PoLoader(new Filesystem, $this->createStub(FileLoader::class), "$directory/cache", false, $directory);
            $store = fn (string $text) => file_put_contents("$directory/en/a.po", "msgid \"a.key\"\nmsgstr \"$text\"\n");

            $store('Old');
            $loader->messages('en');
            $store('New');
            $this->assertSame(['a.key' => 'Old'], $loader->messages('en'));

            $this->app->instance(PoLoader::class, $loader);
            $this->artisan('lang:clear')->assertSuccessful();
            $this->assertSame(['a.key' => 'New'], $loader->messages('en'));
        } finally {
            File::deleteDirectory($directory);
        }
    }

    public function test_every_message_that_the_code_uses_exists(): void
    {
        $known = $this->app->make('translation.loader')->messages('en');
        $missing = [];

        foreach ([app_path(), resource_path('views'), base_path('routes')] as $directory) {
            foreach (File::allFiles($directory) as $file) {
                // Only whole literals: __('common.save'), but not __('stage.'.$name).
                preg_match_all("/(?:__|trans|trans_choice|@lang)\\('(\\w[\\w.-]*\\.\\w[\\w.-]*)'\\s*[,)]/", $file->getContents(), $matches);

                foreach (array_diff($matches[1], array_keys($known)) as $key) {
                    if (! Lang::has($key, 'en')) {
                        $missing[$key] = $file->getRelativePathname();
                    }
                }
            }
        }

        $this->assertSame([], $missing);
    }
}
