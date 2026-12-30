<?php

namespace Pkp\Core\Tests;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Pkp\Core\Testing\TestCase;
use Symfony\Component\Finder\SplFileInfo;

/** What the documents name is there: files, headings, commands, and all that a plugin can use. */
final class DocumentationTest extends TestCase
{
    public function test_links_lead_somewhere(): void
    {
        $missing = [];
        foreach ([$this->root('README.md'), ...array_map(fn (SplFileInfo $file) => $file->getPathname(), $this->documents())] as $file) {
            preg_match_all('/\]\((?!https?:|mailto:)([^)\s]*[.\/#][^)\s]*)\)/', $this->withoutCode(File::get($file)), $links);

            foreach ($links[1] as $link) {
                [$path, $heading] = [...explode('#', $link, 2), ''];
                $target = $path === '' ? $file : dirname($file)."/$path";

                if (! file_exists($target) || ($heading !== '' && ! in_array($heading, $this->headings($target), true))) {
                    $missing[] = Str::after($file, $this->root('')).": $link";
                }
            }
        }

        $this->assertSame([], $missing);
    }

    /** They are written for OJS, or with {app} in place of its name. What only one of the others has is looked for there. */
    public function test_commands_exist(): void
    {
        $known = array_keys(Artisan::all());
        $missing = [];

        foreach ($this->ofThisVersion() as $file) {
            preg_match_all('/(?:php artisan |`)((?:ojs|omp|ops|\{app\}):[a-z][\w:-]*\w)|php artisan ([a-z][\w:-]*\w)/', File::get($file), $commands);

            foreach (array_unique(array_filter([...$commands[1], ...$commands[2]])) as $command) {
                $here = preg_replace('/^(ojs|\{app\}):/', config('pkp.app').':', $command);

                if (! in_array($here, $known, true) && ! Str::startsWith($here, array_diff(['omp:', 'ops:'], [config('pkp.app').':']))) {
                    $missing[] = Str::after($file, $this->root('')).": $command";
                }
            }
        }

        $this->assertSame([], $missing);
    }

    /** With their whole name, as `Pkp\Core\…` or as `App\…` of one of the applications. The plan names what was before, too. */
    public function test_classes_exist(): void
    {
        $missing = [];

        foreach (array_filter($this->ofThisVersion(), fn (string $path) => ! str_contains($path, '/shared-core/')) as $file) {
            preg_match_all('/`(Pkp\\\\Core|App)\\\\((?:\w+\\\\)*\w+)/', File::get($file), $names, PREG_SET_ORDER);

            foreach ($names as [, $root, $name]) {
                $path = str_replace('\\', '/', $name);

                // A directory is a namespace.
                if (glob($this->root($root === 'App' ? 'apps/*/app' : 'packages/core/src')."/$path{,.php}", GLOB_BRACE) === []) {
                    $missing[] = Str::after($file, $this->root('')).": $root\\$name";
                }
            }
        }

        $this->assertSame([], $missing);
    }

    /** Whoever adds something for plugins tells them. */
    public function test_the_guide_for_plugins_is_complete(): void
    {
        $guide = File::get($this->root('docs/refactor/plugins.md'));

        $names = require __DIR__.'/names.php';

        $this->assertSame([], array_values(array_filter(
            [...$names['events'], ...$names['contracts'], ...$names['slots']],
            fn (string $name) => ! str_contains($guide, "`$name`"),
        )));
    }

    /** @return list<string> without the studies, which describe version 3 */
    private function ofThisVersion(): array
    {
        $documents = array_map(fn (SplFileInfo $file) => $file->getPathname(), $this->documents());

        return [$this->root('README.md'), ...array_filter($documents, fn (string $path) => ! str_contains($path, '/study/') && ! preg_match('/README-[23]/', $path))];
    }

    /** @return list<SplFileInfo> */
    private function documents(): array
    {
        return array_values(array_filter(File::allFiles($this->root('docs')), fn (SplFileInfo $file) => $file->getExtension() === 'md'));
    }

    /** @return list<string> as GitHub writes them into addresses */
    private function headings(string $file): array
    {
        preg_match_all('/^#+ (.+)$/m', $this->withoutCode(File::get($file), blocksOnly: true), $headings);

        return array_map(fn (string $heading) => str_replace(' ', '-', preg_replace('/[^\p{L}\p{N}\s_-]/u', '', Str::lower(trim($heading)))), $headings[1]);
    }

    private function withoutCode(string $text, bool $blocksOnly = false): string
    {
        $text = preg_replace('/^( *)```.*?^\1```$/ms', '', $text);

        return $blocksOnly ? $text : preg_replace('/`[^`\n]*`/', '', $text);
    }

    private function root(string $path): string
    {
        return dirname(__DIR__, 3)."/$path";
    }
}
