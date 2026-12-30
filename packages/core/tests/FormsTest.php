<?php

namespace Pkp\Core\Tests;

use Illuminate\Support\Str;
use Pkp\Core\Testing\TestCase;
use Symfony\Component\Finder\Finder;

/** The forms in the views of the core, the themes, the plugins and the applications. */
final class FormsTest extends TestCase
{
    /** Its address is signed, so that it works from an email without a session. */
    private const array WITHOUT_TOKEN = ['core/resources/views/notifications/form.blade.php'];

    public function test_every_form_that_changes_something_has_the_token(): void
    {
        $packages = dirname(__DIR__, 2);
        $directories = [...glob("$packages/*/resources"), ...glob("$packages/plugins/*/resources"), ...glob(dirname($packages).'/apps/*/resources'), ...glob(dirname($packages).'/apps/*/plugins/*/resources')];
        $forms = 0;

        foreach (Finder::create()->files()->in($directories)->name('*.blade.php') as $file) {
            $name = str_replace("$packages/", '', $file->getPathname());

            // A view can have several forms, and each needs its own.
            foreach (array_slice(explode('<form', $file->getContents()), 1) as $rest) {
                $form = Str::before($rest, '</form>');

                if (preg_match('/method=["\']?post/i', $form) === 1) {
                    $forms++;
                    $this->assertSame(! in_array($name, self::WITHOUT_TOKEN, true), str_contains($form, '@csrf'), $name);
                }
            }
        }

        $this->assertGreaterThan(10, $forms);
    }
}
