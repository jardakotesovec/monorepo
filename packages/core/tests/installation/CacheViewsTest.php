<?php

namespace Pkp\Core\Tests\Installation;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Models\Site;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;
use Pkp\Core\Website\Themes;

final class CacheViewsTest extends TestCase
{
    use RefreshDatabase;

    /** As a part of `optimize`, which everybody is told to run after an installation. */
    public function test_the_views_of_the_theme_are_compiled_with_those_of_the_application(): void
    {
        $this->createSite();
        $directory = Storage::fake('local')->path('views');
        File::ensureDirectoryExists($directory);
        config(['view.compiled' => $directory]);
        $this->app->forgetInstance('blade.compiler');
        $this->app->forgetInstance('view.engine.resolver');
        $this->app->forgetInstance('view');

        $this->artisan('view:cache')->assertSuccessful();

        $compiled = implode(array_map(file_get_contents(...), glob("$directory/*.php")));

        foreach (app(Themes::class)->of(Site::current())->views() as $views) {
            $this->assertStringContainsString(realpath($views).'/', $compiled);
        }
    }
}
