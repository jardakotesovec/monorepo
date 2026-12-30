<?php

namespace Pkp\Core\Plugins;

/** A plugin as its author hands it out, in a .tar.gz. Whoever made it may have made a mistake, or mean harm. */
final class PluginArchive
{
    private const int MAX_BYTES = 200_000_000;

    private const int MAX_NAMES = 20_000;

    private const int LONGEST_PATH = 400;

    /** What every system can store under this very name. "." and ".." end with a dot. */
    private const string FILE_NAME = '~^[^\x00-\x1F\x7F-\xFF\\\\/:*?"<>|]{0,200}(?<![ .])$~D';

    /** @var array<string, string> what is there already, by the same in small letters. Directories end with "/" */
    private array $known = [];

    public function __construct(private readonly string $file) {}

    /**
     * @param  string  $directory  empty, and nobody else writes there
     *
     * @throws PluginRefused with some files in the directory, which somebody has to delete
     */
    public function unpackTo(string $directory): void
    {
        $archive = new TarFile($this->file, self::MAX_BYTES);

        foreach ($archive->entries() as ['name' => $name, 'isDirectory' => $isDirectory]) {
            $path = preg_replace('~^(\./+)+~', '', $isDirectory ? rtrim($name, '/').'/' : $name);

            if ($isDirectory && $path === '') {
                continue;
            }

            $path = $this->checked($path);
            $parent = "$directory/".($isDirectory ? $path : dirname($path));
            is_dir($parent) || mkdir($parent, 0755, true);

            if (! $isDirectory) {
                $archive->copyTo("$directory/$path");
            }
        }
    }

    /** @return string the path, which stays in the directory and is the only one of this name */
    private function checked(string $path): string
    {
        $isDirectory = str_ends_with($path, '/');
        $names = explode('/', $isDirectory ? substr($path, 0, -1) : $path);

        if (strlen($path) > self::LONGEST_PATH || array_any($names, fn (string $name) => $name === '' || ! preg_match(self::FILE_NAME, $name))) {
            throw new PluginRefused('The archive has a file with a name that leads elsewhere, or that not every system can have: '.TarFile::printable($path));
        }

        foreach (array_keys($names) as $depth) {
            $isFile = ! $isDirectory && $depth === array_key_last($names);
            $this->remember(implode('/', array_slice($names, 0, $depth + 1)), $isFile);
        }

        return implode('/', $names);
    }

    /** Many systems take Grant.php and grant.php for the same file, so one would replace the other. */
    private function remember(string $path, bool $isFile): void
    {
        $entry = $isFile ? $path : "$path/";
        $other = $this->known[strtolower($path)] ?? null;

        if ($other !== null && ($isFile || $other !== $entry)) {
            throw new PluginRefused("The archive has $other and $entry. On many systems that is the same.");
        }

        $this->known[strtolower($path)] = $entry;

        if (count($this->known) > self::MAX_NAMES) {
            throw new PluginRefused('The archive has too many files.');
        }
    }
}
