<?php

namespace Pkp\Core\Enums;

/** Format of an opened file, stored in the file_type column of the usage statistics. */
enum UsageFileType: int
{
    case Html = 1;
    case Pdf = 2;
    case Other = 3;
    case WordProcessor = 4;

    public static function of(string $mimeType): self
    {
        return match ($mimeType) {
            'text/html' => self::Html,
            'application/pdf', 'application/x-pdf', 'text/pdf', 'text/x-pdf' => self::Pdf,
            'application/msword', 'application/word', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => self::WordProcessor,
            default => self::Other,
        };
    }
}
