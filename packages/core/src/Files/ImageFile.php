<?php

namespace Pkp\Core\Files;

use GdImage;

/** Opens pictures to see whether they are whole, or to draw them again. */
final class ImageFile
{
    /** More than this would need too much memory to be read. */
    public const int MAX_PIXELS = 25_000_000;

    /** For what happens in the request of anybody, so it has to do with less memory. */
    private const int MAX_PIXELS_IN_PASSING = 12_000_000;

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
            && $width * $height <= self::MAX_PIXELS_IN_PASSING
            && self::read($path) === null;
    }

    /**
     * Writes a copy that fits into this size, unless it is there already.
     *
     * @return array{width: int, height: int}|null its size. Null without a copy: the picture is small enough, or cannot be read
     */
    public static function shrink(string $path, string $target, int $maxWidth, int $maxHeight): ?array
    {
        [$width, $height] = @getimagesize($path) ?: [0, 0];
        $scale = min($maxWidth / max(1, $width), $maxHeight / max(1, $height));

        if ($width * $height === 0 || $width * $height > self::MAX_PIXELS_IN_PASSING || $scale >= 1) {
            return null;
        }

        $size = ['width' => max(1, (int) round($width * $scale)), 'height' => max(1, (int) round($height * $scale))];
        [$presentWidth, $presentHeight] = @getimagesize($target) ?: [0, 0];

        return [$presentWidth, $presentHeight] === array_values($size) || self::writeCopy($path, $target, ...$size) ? $size : null;
    }

    private static function writeCopy(string $path, string $target, int $width, int $height): bool
    {
        $picture = self::read($path);

        if ($picture === null) {
            return false;
        }

        $copy = imagecreatetruecolor($width, $height);
        imagealphablending($copy, false);
        imagesavealpha($copy, true);
        imagecopyresampled($copy, $picture, 0, 0, 0, 0, $width, $height, imagesx($picture), imagesy($picture));

        // Nobody gets half of it while it is written.
        $unfinished = $target.'.'.bin2hex(random_bytes(4));

        return match (getimagesize($path)[2]) {
            IMAGETYPE_JPEG => imagejpeg($copy, $unfinished, 85),
            IMAGETYPE_PNG => imagepng($copy, $unfinished),
            default => imagegif($copy, $unfinished),
        } && rename($unfinished, $target);
    }
}
