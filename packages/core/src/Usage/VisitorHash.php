<?php

namespace Pkp\Core\Usage;

/**
 * Tells visitors apart for a day without knowing who they are: addresses are
 * hashed with a salt that is thrown away the next day.
 */
final readonly class VisitorHash
{
    private const string FILE = UsageFiles::ROOT.'/salt';

    public function __construct(private UsageFiles $files) {}

    public function of(string $ip): string
    {
        return hash('sha256', $ip.$this->salt());
    }

    /** All visitors of a day need the same one, also those that come at the same moment. */
    private function salt(): string
    {
        $this->files->disk()->makeDirectory(UsageFiles::ROOT);
        $path = $this->files->disk()->path(self::FILE);
        $file = fopen($path, 'c+b');
        flock($file, LOCK_EX);

        try {
            clearstatcache(true, $path);
            $salt = trim((string) stream_get_contents($file));

            if ($salt === '' || now()->setTimestamp(filemtime($path))->isBefore(today())) {
                $salt = bin2hex(random_bytes(32));
                ftruncate($file, 0);
                rewind($file);
                fwrite($file, $salt);
                fflush($file);
            }

            return $salt;
        } finally {
            flock($file, LOCK_UN);
            fclose($file);
        }
    }
}
