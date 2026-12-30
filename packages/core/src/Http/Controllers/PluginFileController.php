<?php

namespace Pkp\Core\Http\Controllers;

use Pkp\Core\Plugins\PluginManager;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Scripts, styles, fonts and pictures of plugins, from their directory dist.
 * So a plugin works as soon as it is there, without copying anything into the
 * public directory.
 */
final readonly class PluginFileController
{
    private const array TYPES = [
        'js' => 'text/javascript', 'mjs' => 'text/javascript', 'css' => 'text/css', 'json' => 'application/json', 'map' => 'application/json',
        'woff2' => 'font/woff2', 'woff' => 'font/woff', 'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg',
        'gif' => 'image/gif', 'webp' => 'image/webp', 'wasm' => 'application/wasm', 'ttf' => 'font/ttf', 'pfb' => 'application/x-font-type1',
        'html' => 'text/html; charset=utf-8', 'ftl' => 'text/plain; charset=utf-8', 'icc' => 'application/vnd.iccprofile', 'bcmap' => 'application/octet-stream',
    ];

    public function __invoke(PluginManager $plugins, string $name, string $path): BinaryFileResponse
    {
        abort_if(str_contains($path, "\0"), 404);
        $directory = $plugins->find($name)?->path('dist') ?? abort(404);
        $file = realpath("$directory/$path");
        $type = self::TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;

        abort_if($file === false || $type === null || ! is_file($file) || ! str_starts_with($file, realpath($directory).DIRECTORY_SEPARATOR), 404);

        return response()->file($file, [
            'Content-Type' => $type,
            // The version of the plugin is in the address.
            'Cache-Control' => 'public, max-age=31536000',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
