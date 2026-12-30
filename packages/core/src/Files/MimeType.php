<?php

namespace Pkp\Core\Files;

use Illuminate\Http\UploadedFile;

/**
 * The type of a file from its content. The name only helps where the content
 * says too little: an office document looks like a zip archive, a style sheet
 * or a page without its first lines like plain text.
 */
final class MimeType
{
    private const array TOO_GENERAL = [
        'application/octet-stream', 'application/zip', 'text/plain', 'application/CDFV2',
        'application/vnd.ms-office', 'application/x-empty', 'text/xml', 'application/xml',
    ];

    /** Types the name may claim, because they are what the general type stands for. */
    private const array BY_EXTENSION = [
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'odt' => 'application/vnd.oasis.opendocument.text',
        'ods' => 'application/vnd.oasis.opendocument.spreadsheet',
        'doc' => 'application/msword',
        'xls' => 'application/vnd.ms-excel',
        'ppt' => 'application/vnd.ms-powerpoint',
        'epub' => 'application/epub+zip',
        'html' => 'text/html',
        'htm' => 'text/html',
        'xhtml' => 'text/html',
        'css' => 'text/css',
        'csv' => 'text/csv',
        'md' => 'text/markdown',
        'tex' => 'application/x-tex',
        'bib' => 'application/x-bibtex',
        'ris' => 'application/x-research-info-systems',
        'json' => 'application/json',
        'xml' => 'text/xml',
    ];

    public static function isXml(?string $type): bool
    {
        return in_array($type, ['application/xml', 'text/xml'], true);
    }

    public static function isHtml(?string $type): bool
    {
        return in_array($type, ['text/html', 'application/xhtml+xml'], true);
    }

    public static function of(UploadedFile $file): string
    {
        return self::fromPath($file->getRealPath(), $file->getClientOriginalName());
    }

    public static function fromPath(string $path, string $name): string
    {
        $type = new \finfo(FILEINFO_MIME_TYPE)->file($path) ?: 'application/octet-stream';
        $byName = self::BY_EXTENSION[strtolower(pathinfo($name, PATHINFO_EXTENSION))] ?? null;

        return in_array($type, self::TOO_GENERAL, true) && $byName !== null ? $byName : $type;
    }
}
