<?php

namespace Pkp\Core\Installation;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Before there is an account, the page /index/install is open to everybody. Whoever installs shows with this code that the
 * server is theirs: it is in a file that only they can read.
 */
final readonly class InstallCode
{
    public const string FILE = 'storage/app/install-code.txt';

    /** So long that nobody can guess it, however often they try. */
    private const int LENGTH = 24;

    public function __construct(private Filesystem $files) {}

    /** Somebody who cannot read the file of the web server can put one of their own there. */
    public function prepare(): void
    {
        if (strlen($this->read()) < self::LENGTH) {
            $this->files->replace($this->path(), Str::random(self::LENGTH)."\n", 0600);
        }
    }

    public function matches(string $given): bool
    {
        $code = $this->read();

        return strlen($code) >= self::LENGTH && hash_equals($code, trim($given));
    }

    public function delete(): void
    {
        $this->files->delete($this->path());
    }

    private function read(): string
    {
        return $this->files->exists($this->path()) ? trim($this->files->get($this->path())) : '';
    }

    private function path(): string
    {
        return storage_path(Str::after(self::FILE, 'storage/'));
    }
}
