<?php

namespace Pkp\Core\Tests;

use Illuminate\Foundation\Application;
use Illuminate\Support\Str;
use Pkp\Core\Package;
use Pkp\Core\Testing\TestCase;
use ReflectionClass;

final class EnvironmentExampleTest extends TestCase
{
    public function test_every_variable_of_the_configuration_is_explained(): void
    {
        $this->assertSame([], array_values(array_diff($this->read(config_path(), Package::path('config')), $this->explained())));
    }

    public function test_every_variable_that_is_explained_has_an_effect(): void
    {
        // What an application does not say itself comes from the framework.
        $framework = dirname(new ReflectionClass(Application::class)->getFileName(), 4).'/config';

        $this->assertSame([], array_values(array_diff($this->explained(), $this->read(config_path(), Package::path('config'), $framework))));
    }

    /** They can be on one host, where a cookie with the same name would sign out the users of the other one. */
    public function test_the_cookie_and_the_cache_do_not_have_the_name_of_another_application(): void
    {
        $others = array_diff(['ojs', 'omp', 'ops'], [config('pkp.app')]);

        $this->assertFalse(Str::contains(config('session.cookie').' '.config('cache.prefix'), $others));
    }

    /** @return list<string> */
    private function explained(): array
    {
        preg_match_all('/^(?:# )?([A-Z0-9_]+)=/m', file_get_contents(Package::path('.env.example')), $names);

        return $names[1];
    }

    /** @return list<string> */
    private function read(string ...$directories): array
    {
        $files = array_merge(...array_map(fn (string $directory) => glob("$directory/*.php"), $directories));
        preg_match_all("/\\benv\\(\\s*'([A-Z0-9_]+)'/", implode('', array_map(file_get_contents(...), $files)), $names);

        return array_values(array_unique($names[1]));
    }
}
