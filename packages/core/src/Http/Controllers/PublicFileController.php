<?php

namespace Pkp\Core\Http\Controllers;

use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Logos, covers, style sheets and images in texts: /public/contexts/1/logo.png.
 *
 * Old versions kept whatever was uploaded in this directory. So a type that is
 * not known to be harmless is only offered for download, and an SVG, which can
 * have scripts, is shown without running them.
 */
final readonly class PublicFileController
{
    private const array TYPES = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif',
        'webp' => 'image/webp', 'svg' => 'image/svg+xml', 'ico' => 'image/x-icon',
        'css' => 'text/css', 'woff' => 'font/woff', 'woff2' => 'font/woff2',
        'pdf' => 'application/pdf', 'txt' => 'text/plain',
    ];

    public function __construct(#[Storage('public')] private Filesystem $disk) {}

    public function __invoke(Request $request, string $path): BinaryFileResponse
    {
        // Neither hidden files nor a way out of the directory, nor what no name of a file has.
        abort_if(Str::contains($path, ['/.', '\\']) || preg_match('/[[:cntrl:]]/', $path) === 1, 404);
        $file = $this->disk->path($path);
        abort_unless(is_file($file), 404);

        $type = self::TYPES[Str::lower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;

        $response = response()->file($file, [
            'Content-Type' => $type ?? 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            // Browsers do not show a PDF in a sandbox.
            ...($type === 'application/pdf' ? [] : ['Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox"]),
            ...($type === null ? ['Content-Disposition' => 'attachment'] : []),
        ]);

        $response->setPublic()->setMaxAge(3600)->isNotModified($request);

        return $response;
    }
}
