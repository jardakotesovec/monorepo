<?php

namespace App\Files;

use GdImage;

/** Opens pictures to see whether they are whole, or to draw them again. */
final class ImageFile
{
    /** More than this would need too much memory to be read. */
    public const int MAX_PIXELS = 25_000_000;

    /** Checking is for everybody who saves a form, so it has to do with less memory. */
    private const int MAX_PIXELS_TO_CHECK = 12_000_000;

    /** Null if it is no picture, damaged or too large. */
    public static function read(string $path): ?GdImage
    {
        [$width, $height, $type] = @getimagesize($path) ?: [0, 0, null];

        if ($width * $height === 0 || $width * $height > self::MAX_PIXELS) {
            return null;
        }

        return match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_GIF => @imagecreatefromgif($path),
            default => false,
        } ?: null;
    }

    /** The beginning of the file can look right although the rest is broken. Very large pictures and other formats are not looked into. */
    public static function isDamaged(string $path): bool
    {
        [$width, $height, $type] = @getimagesize($path) ?: [0, 0, null];

        return in_array($type, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF], true)
            && $width * $height <= self::MAX_PIXELS_TO_CHECK
            && self::read($path) === null;
    }
}
