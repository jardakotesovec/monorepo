<?php

namespace Pkp\Core\Files;

use GdImage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\User;

/**
 * The pictures of users on their public profiles.
 *
 * An image is always drawn anew. This brings it down to size and leaves behind
 * what a picture from a phone or from an attacker has in it besides the picture.
 */
final readonly class ProfileImages
{
    public const array TYPES = ['image/jpeg', 'image/png', 'image/gif'];

    private const int SIZE = 150;

    private const string DIRECTORY = 'site';

    public function __construct(private Uploads $uploads) {}

    /** @return bool false if the upload is not an image that can be used */
    public function save(User $user, TemporaryFile $upload): bool
    {
        if (! $image = ImageFile::read($this->uploads->path($upload, absolute: true))) {
            return false;
        }

        $image = $this->scale($image);
        $isPhoto = $upload->file_type === 'image/jpeg';
        // The time in the name makes browsers load a new picture.
        $name = "profileImage-$user->id-".now()->getTimestamp().($isPhoto ? '.jpg' : '.png');

        ob_start();
        $isPhoto ? imagejpeg($image, null, 90) : imagepng($image);
        $this->disk()->put(self::DIRECTORY."/$name", (string) ob_get_clean());

        $previous = $user->profile_image['uploadName'] ?? null;
        $user->update(['profile_image' => [
            'name' => Str::limit($upload->original_file_name, 100, ''),
            'uploadName' => $name,
            'dateUploaded' => now()->format('Y-m-d H:i:s'),
        ]]);

        $this->uploads->delete($upload);
        $this->deleteFile($previous === $name ? null : $previous);

        return true;
    }

    public function delete(User $user): void
    {
        $this->deleteFile($user->profile_image['uploadName'] ?? null);

        if ($user->exists) {
            $user->update(['profile_image' => null]);
        }
    }

    public function url(User $user): ?string
    {
        $name = $user->profile_image['uploadName'] ?? null;

        return $name === null ? null : $this->disk()->url(self::DIRECTORY."/$name");
    }

    private function deleteFile(?string $name): void
    {
        if ($name !== null) {
            $this->disk()->delete(self::DIRECTORY.'/'.basename($name));
        }
    }

    private function scale(GdImage $image): GdImage
    {
        [$width, $height] = [imagesx($image), imagesy($image)];
        $scale = min(1, self::SIZE / max($width, $height));
        $target = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $image, 0, 0, 0, 0, imagesx($target), imagesy($target), $width, $height);

        return $target;
    }

    private function disk(): Filesystem
    {
        return Storage::disk('public');
    }
}
