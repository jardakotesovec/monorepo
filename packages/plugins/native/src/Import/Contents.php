<?php

namespace NativeXml\Import;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Pkp\Core\Files\Uploads;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Models\TemporaryFile;
use Throwable;

/** Gets at the contents of a file: they are in the XML, or it says where they are. */
final readonly class Contents
{
    private const int TIMEOUT = 600;

    public function __construct(private Uploads $uploads) {}

    /**
     * To be used at once, like an upload.
     *
     * @param  Element  $element  with "embed" or "href" in it
     * @param  string  $name  with the extension
     */
    public function take(Element $element, string $name, Session $session): ?TemporaryFile
    {
        $embed = $element->child('embed');
        $address = $element->child('href')?->attribute('src');

        $path = match (true) {
            $embed !== null => $embed->file,
            $address !== null => $this->fetch($address, $session),
            default => null,
        };

        if ($path === null) {
            // About an address it was said already.
            $address === null && $session->error('plugins.importexport.native.import.error.contentsUnreadable', ['name' => $name]);

            return null;
        }

        $size = $element->attribute('filesize');

        if ($size !== null && $size !== (string) filesize($path)) {
            $session->warning('plugins.importexport.common.error.filesizeMismatch', ['expected' => $size, 'actual' => filesize($path)]);
        }

        return $this->uploads->fromDisk($path, $name);
    }

    /** It is not what it should be. */
    public function discard(TemporaryFile $upload): void
    {
        $this->uploads->delete($upload);
    }

    /**
     * Only for commands. In the browser a file could make the server read its
     * own files or addresses inside of its network. Also here the file cannot
     * name everything on the machine, only what lies beside it.
     */
    private function fetch(string $address, Session $session): ?string
    {
        if (! $session->run->inConsole) {
            $session->error('plugins.importexport.native.import.error.addressNotAllowed', ['address' => $address]);

            return null;
        }

        $target = $session->run->temporaryDirectory().'/'.Str::ulid()->toBase32();

        $isThere = preg_match('~^https?://~i', $address) === 1
            ? $this->download($address, $target)
            : $this->copy($address, dirname($session->run->source()), $target);

        if (! $isThere) {
            $session->error('plugins.importexport.native.import.error.addressUnreadable', ['address' => $address]);

            return null;
        }

        return $target;
    }

    private function download(string $address, string $target): bool
    {
        try {
            return Http::timeout(self::TIMEOUT)->sink($target)->get($address)->successful() && is_file($target);
        } catch (Throwable) {
            return false;
        }
    }

    private function copy(string $address, string $directory, string $target): bool
    {
        $directory = (string) realpath($directory);
        $path = realpath(str_starts_with($address, '/') ? $address : "$directory/$address");

        return $path !== false && is_file($path) && str_starts_with($path, rtrim($directory, '/').'/') && copy($path, $target);
    }
}
