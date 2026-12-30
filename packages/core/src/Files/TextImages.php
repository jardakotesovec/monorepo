<?php

namespace Pkp\Core\Files;

use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Pkp\Core\Models\User;

/** The images that users put into texts. Everybody can add some, so there is a limit and no type that can have scripts. */
final readonly class TextImages
{
    public const array TYPES = [
        'image/gif' => 'gif', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
    ];

    public function __construct(
        #[Storage('public')] private Filesystem $disk,
        #[Config('pkp.public_image_quota')] private int $quota,
        #[Config('app.key')] private string $key,
    ) {}

    /** @return string its address */
    public function add(UploadedFile $image, User $user): string
    {
        $extension = self::TYPES[(string) $image->getMimeType()];
        $path = $this->directoryOf($user).'/'.strtolower(Str::ulid()).".$extension";

        $this->disk->putFileAs(dirname($path), $image, basename($path));

        return $this->disk->url($path);
    }

    /** Kilobytes that the user can still use. */
    public function spaceLeft(User $user): int
    {
        $used = array_sum(array_map($this->disk->size(...), $this->disk->files($this->directoryOf($user))));

        return max(0, $this->quota - (int) ceil($used / 1024));
    }

    /** Without the user's name or id, because the address would tell authors who their reviewer is. */
    private function directoryOf(User $user): string
    {
        return 'site/images/'.substr(hash_hmac('sha256', "public images of $user->id", $this->key), 0, 32);
    }
}
