<?php

namespace Pkp\Core\Plugins;

use Generator;

/**
 * A .tar.gz, read from its beginning to its end.
 *
 * PharData of PHP is no help with an archive from elsewhere: it unpacks all of it before one can look, takes a link for a
 * file, and of two files with the same name shows only the last.
 */
final class TarFile
{
    private const int BLOCK = 512;

    /** A name that is too long for its place is written before the file, as if it were a file itself. */
    private const int LONGEST_NAME = 65536;

    /** @var resource */
    private $stream;

    /** Bytes of the present file that nobody has read yet. */
    private int $left = 0;

    /** @param int $limit bytes that it may have when it is unpacked */
    public function __construct(string $file, private readonly int $limit)
    {
        $this->stream = @gzopen($file, 'rb') ?: throw new PluginRefused("The file [$file] cannot be read.");
    }

    /**
     * What is in it. While one entry is there, copyTo() writes its contents.
     *
     * @return Generator<int, array{name: string, isDirectory: bool}>
     *
     * @throws PluginRefused if there is something else than files and directories in it
     */
    public function entries(): Generator
    {
        $longName = null;
        $size = 0;

        // It ends with blocks of zeros.
        while (trim($block = $this->read(self::BLOCK), "\0") !== '') {
            $header = $this->header($block);
            $this->left = $header['size'];
            $size += self::BLOCK + $this->left;

            // A small archive can become as large as the disk.
            if ($size > $this->limit) {
                throw new PluginRefused('The archive is too large: unpacked, a plugin may have '.intdiv($this->limit, 1_000_000).' MB.');
            }

            $padding = -$this->left & (self::BLOCK - 1);

            switch ($header['type']) {
                case 'x':
                    $longName = $this->nameInAttributes($this->shortText()) ?? $longName;
                    break;
                case 'L':
                    $longName = rtrim($this->shortText(), "\0");
                    break;
                case 'g': // about the whole archive, such as the commit it was made from
                    break;
                case '0': case "\0": case '5':
                    $name = $longName ?? $header['name'];
                    $longName = null;
                    yield ['name' => $name, 'isDirectory' => $header['type'] === '5' || str_ends_with($name, '/')];
                    break;
                case '1': case '2': case 'K':
                    throw new PluginRefused('The archive has a link in it'.($header['type'] === 'K' ? '' : ', '.self::printable($header['name'])).'. A plugin has only files and directories.');
                default:
                    throw new PluginRefused('The archive has something in it that is neither a file nor a directory: '.self::printable($header['name']));
            }

            $this->copyTo(null);
            $this->read($padding);
        }
    }

    /** @param string|null $path of a file that is not there yet. Without it the contents are left out */
    public function copyTo(?string $path): void
    {
        $file = $path === null ? null : fopen($path, 'xb');

        while ($this->left > 0) {
            $chunk = $this->read(min($this->left, 65536));
            $this->left -= strlen($chunk);
            $file && fwrite($file, $chunk);
        }

        $file && fclose($file);
    }

    /** What a message can show of a name that somebody else has chosen. */
    public static function printable(string $name): string
    {
        return addcslashes(substr($name, 0, 200), "\0..\37\177..\377");
    }

    /** @return array{name: string, size: int, type: string} */
    private function header(string $block): array
    {
        $header = unpack('Z100name/x24/a12size/x12/a8checksum/a1type/x100/a6magic/x82/Z155prefix', $block);
        $sum = array_sum(unpack('C*', substr_replace($block, str_repeat(' ', 8), 148, 8)));

        if (self::number($header['checksum']) !== $sum) {
            throw new PluginRefused('This is not a .tar.gz, or it is damaged.');
        }

        // Of GNU there are other things in this place.
        $prefix = $header['magic'] === "ustar\0" && $header['prefix'] !== '' ? "{$header['prefix']}/" : '';

        return ['name' => $prefix.$header['name'], 'size' => self::number($header['size']), 'type' => $header['type']];
    }

    /** They are written as text, in octal digits. */
    private static function number(string $field): int
    {
        $digits = trim($field, " \0");

        return preg_match('/^[0-7]*$/', $digits) ? (int) octdec($digits) : throw new PluginRefused('This is not a .tar.gz, it is damaged, or a file in it is too large.');
    }

    private function shortText(): string
    {
        $text = $this->left > self::LONGEST_NAME ? throw new PluginRefused('The archive has a name in it that is too long.') : $this->read($this->left);
        $this->left = 0;

        return $text;
    }

    /** Lines such as "30 path=funding/src/Grant.php", with their own length at the beginning. */
    private function nameInAttributes(string $text): ?string
    {
        $name = null;

        for ($position = 0; $position < strlen($text); $position += (int) $line[1]) {
            if (! preg_match('/\G([1-9]\d{0,5}) ([^=\n]+)=/', $text, $line, 0, $position)) {
                throw new PluginRefused('This is not a .tar.gz, or it is damaged.');
            }

            $before = strlen($line[0]);

            // Files of more than 8 GB, and those with holes.
            if ($line[2] === 'size' || str_starts_with($line[2], 'GNU.sparse')) {
                throw new PluginRefused('The archive has a file in it that is too large.');
            }

            if ($line[2] === 'path') {
                $name = substr($text, $position + $before, (int) $line[1] - $before - 1);
            }
        }

        return $name;
    }

    private function read(int $bytes): string
    {
        $data = '';

        while (strlen($data) < $bytes) {
            $more = @gzread($this->stream, $bytes - strlen($data));

            if ($more === false || $more === '') {
                throw new PluginRefused('This is not a .tar.gz, or it is not complete.');
            }

            $data .= $more;
        }

        return $data;
    }
}
