<?php

namespace Pkp\Core\Files;

use Illuminate\Container\Attributes\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Filesystem\LocalFilesystemAdapter;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Sends a file from the private disk. Nothing that users uploaded can run as a
 * page of this site: only harmless types are shown in the browser, everything
 * else is saved.
 */
final readonly class Download
{
    private const array SHOWN_IN_BROWSER = [
        'application/pdf', 'text/plain', 'image/png', 'image/jpeg', 'image/gif', 'image/webp',
        'audio/mpeg', 'audio/ogg', 'audio/wav', 'video/mp4', 'video/webm', 'video/ogg',
    ];

    public function __construct(#[Storage('local')] private FilesystemAdapter $disk) {}

    /** Whether somebody opens the file. A PDF is read in many parts, but that is one visit. */
    public static function isBeginning(Request $request): bool
    {
        return in_array($request->header('Range'), [null, 'bytes=0-'], true);
    }

    /** @param bool $inline show it in the browser if that is safe */
    public function send(string $path, string $name, string $type, bool $inline = false): StreamedResponse
    {
        abort_unless($this->disk->exists($path), 404);

        $inline = $inline && in_array($type, self::SHOWN_IN_BROWSER, true);

        return $this->disk->response($path, FileName::forDownload($name, $path), [
            'Content-Type' => $type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-cache',
            // Browsers do not show a PDF in a sandbox.
            ...($inline ? [] : ['Content-Security-Policy' => "default-src 'none'; sandbox"]),
        ], $inline ? 'inline' : 'attachment');
    }

    /**
     * The same for a file that browsers read in parts, such as a PDF or a film,
     * as far as the disk can do that.
     */
    public function sendInParts(string $path, string $name, string $type, bool $inline = false): Response
    {
        $response = $this->send($path, $name, $type, $inline);

        if (! $this->disk instanceof LocalFilesystemAdapter) {
            return $response;
        }

        return new BinaryFileResponse($this->disk->path($path), headers: $response->headers->all());
    }
}
