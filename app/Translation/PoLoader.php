<?php

namespace App\Translation;

use Gettext\Loader\PoLoader as GettextLoader;
use Gettext\Translation;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Translation\FileLoader;

/**
 * Serves the community's .po files to Laravel's translator.
 *
 * Every message has a dotted key, e.g. `submission.title`, and is available as
 * `__('submission.title')`. The files of one language are compiled to a PHP
 * array that opcache keeps in memory. It is rebuilt when a file changes; in
 * production nobody looks for changes, and `php artisan lang:clear` says so.
 */
final class PoLoader implements Loader
{
    /** @var list<string> directories that hold {locale}/*.po, later ones win */
    private array $paths;

    /** @param FileLoader $files loads the framework's own messages, e.g. validation */
    public function __construct(
        private readonly Filesystem $disk,
        private readonly FileLoader $files,
        private readonly string $cachePath,
        private readonly bool $checkForChanges,
        string ...$paths,
    ) {
        $this->paths = array_values($paths);
    }

    /** Plugins add their own locale directory here. */
    public function addPath(string $path): void
    {
        $this->paths[] = $path;
    }

    /** The messages of one directory without those of the others. */
    public function only(string $path): self
    {
        return new self($this->disk, $this->files, $this->cachePath, $this->checkForChanges, $path);
    }

    public function load($locale, $group, $namespace = null): array
    {
        return $group === '*' && $namespace === '*'
            ? $this->messages($locale)
            : $this->files->load($locale, $group, $namespace);
    }

    public function addNamespace($namespace, $hint): void
    {
        $this->files->addNamespace($namespace, $hint);
    }

    public function addJsonPath($path): void
    {
        $this->files->addJsonPath($path);
    }

    public function namespaces(): array
    {
        return $this->files->namespaces();
    }

    /** @return array<string, string> all messages of a language */
    public function messages(string $locale): array
    {
        $cached = $this->cachePath.'/'.$locale.'-'.hash('xxh64', implode('|', $this->paths)).'.php';

        if (is_file($cached) && (! $this->checkForChanges || filemtime($cached) >= $this->lastChange($locale))) {
            return require $cached;
        }

        return $this->compile($locale, $cached);
    }

    /** Compile all languages anew when they are needed. */
    public function clear(): void
    {
        $this->disk->delete($this->disk->glob("$this->cachePath/*.php"));
    }

    /** How much of the English messages a language has, from 0 to 1. */
    public function completeness(string $locale): float
    {
        $all = $this->messages('en');

        return $all === [] ? 1 : count(array_intersect_key($all, $this->messages($locale))) / count($all);
    }

    /** @return array<string, string> */
    private function compile(string $locale, string $target): array
    {
        $messages = [];

        foreach ($this->sources($locale) as $file) {
            foreach ((new GettextLoader)->loadFile($file) as $entry) {
                // Disabled ones (#~) are no longer used and only kept for the translators.
                if (! $entry->isDisabled() && filled($text = $this->text($entry))) {
                    $messages[$entry->getOriginal()] = $text;
                }
            }
        }

        $this->disk->ensureDirectoryExists($this->cachePath);
        $this->disk->replace($target, '<?php return '.var_export($messages, true).';');

        return $messages;
    }

    /** Plural forms are joined in Laravel's own format for trans_choice(). */
    private function text(Translation $entry): string
    {
        return implode('|', array_filter([$entry->getTranslation(), ...$entry->getPluralTranslations()], filled(...)));
    }

    /** @return list<string> in each directory locale.po last: it words some general messages for a journal */
    private function sources(string $locale): array
    {
        return array_merge(...array_map(fn (string $path) => [
            ...array_diff(glob("$path/$locale/*.po") ?: [], ["$path/$locale/locale.po"]),
            ...glob("$path/$locale/locale.po") ?: [],
        ], $this->paths));
    }

    private function lastChange(string $locale): int
    {
        return max([0, ...array_map(filemtime(...), $this->sources($locale))]);
    }
}
