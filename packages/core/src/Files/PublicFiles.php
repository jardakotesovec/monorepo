<?php

namespace Pkp\Core\Files;

use Illuminate\Container\Attributes\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\User;

/**
 * Files for everybody that belong to a context or to the site: logos, covers,
 * style sheets. Their addresses are on other sites and in texts, so the
 * directories stay as they are.
 *
 * What add() gives is stored in a setting, and the other methods take it.
 */
final readonly class PublicFiles
{
    public const array IMAGE_TYPES = [...TextImages::TYPES, 'image/vnd.microsoft.icon' => 'ico', 'image/x-icon' => 'ico'];

    /** @param string $folder below the directory of the owner, see in() */
    public function __construct(#[Storage('public')] private FilesystemAdapter $disk, private Uploads $uploads, private ApplicationDefinition $application, private string $folder = '') {}

    /** The same for files in a subdirectory, e.g. `$files->in('announcements')->url($context, $image)`. */
    public function in(string $folder): self
    {
        return new self($this->disk, $this->uploads, $this->application, "$folder/");
    }

    /**
     * Take over an upload. The file goes again if the transaction fails.
     *
     * @param  string  $name  what it is, e.g. pageHeaderLogoImageEn
     * @param  string|null  $extension  only for what is not an image. Check the type of the upload before
     * @return array<string, mixed>
     */
    public function add(Context|Site $owner, TemporaryFile $upload, string $name, ?string $extension = null): array
    {
        [$width, $height] = @getimagesize($this->uploads->path($upload, absolute: true)) ?: [null, null];
        // The time makes browsers load a new file, and keeps the old one until the change is saved.
        $file = "$name-".now()->getTimestampMs().'.'.($extension ?? self::IMAGE_TYPES[$upload->file_type]);
        $path = $this->path($owner, $file);

        DB::afterRollBack(fn () => $this->disk->delete($path));
        $this->uploads->moveTo($upload, $this->disk, $path);

        return array_filter([
            'name' => $upload->original_file_name,
            'uploadName' => $file,
            'width' => $width,
            'height' => $height,
            'dateUploaded' => now()->format('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Do what a form says about one file: a new upload takes the place of the
     * present one, null removes it, and without an upload only the text changes.
     *
     * Call it in the transaction that saves the result. What is replaced goes when it ends.
     *
     * @param  array<string, mixed>|null  $current
     * @param  array{uploadId?: int, altText?: string|null}|null  $new
     * @return array<string, mixed>|null what is to be stored
     */
    public function replace(Context|Site $owner, ?array $current, ?array $new, string $name, User $user, ?string $extension = null): ?array
    {
        if ($new !== null && ! isset($new['uploadId'])) {
            return $current === null ? null : [...$current, ...$new];
        }

        $upload = $new === null ? null : ($this->uploads->find($new['uploadId'], $user) ?? abort(422));
        $file = $upload === null ? null : $this->add($owner, $upload, $name, $extension);
        $this->delete($owner, $current);

        return $file === null ? null : [...$file, ...Arr::only($new, 'altText')];
    }

    /**
     * When the transaction is through.
     *
     * @param  array<string, mixed>|null  $file
     */
    public function delete(Context|Site $owner, ?array $file): void
    {
        if (isset($file['uploadName'])) {
            DB::afterCommit(fn () => $this->disk->delete([$this->path($owner, $file['uploadName']), $this->path($owner, self::smallName($file))]));
        }
    }

    /** @param array<string, mixed>|null $file */
    public function url(Context|Site $owner, ?array $file): ?string
    {
        return isset($file['uploadName']) ? $this->disk->url($this->path($owner, $file['uploadName'])) : null;
    }

    /**
     * For the API.
     *
     * @param  array<string, mixed>|null  $file
     * @return array{name: string, url: string|null, width: int|null, height: int|null, altText: string|null}|null
     */
    public function describe(Context|Site $owner, ?array $file): ?array
    {
        return isset($file['uploadName']) ? [
            'name' => $file['name'] ?? $file['originalFilename'] ?? $file['uploadName'],
            'url' => $this->url($owner, $file),
            'width' => $file['width'] ?? null,
            'height' => $file['height'] ?? null,
            'altText' => $file['altText'] ?? null,
        ] : null;
    }

    /**
     * The same for the small copy of an image, as lists show it. It is made when somebody asks for it, and again when
     * another size is wanted. Where there can be none, e.g. of an SVG, it is the image itself.
     *
     * @param  array<string, mixed>|null  $file
     * @return array{name: string, url: string|null, width: int|null, height: int|null, altText: string|null}|null
     */
    public function describeSmall(Context|Site $owner, ?array $file, int $maxWidth, int $maxHeight): ?array
    {
        $image = $this->describe($owner, $file);

        if ($image === null) {
            return null;
        }

        $small = $this->path($owner, self::smallName($file));
        $size = ImageFile::shrink($this->disk->path($this->path($owner, $file['uploadName'])), $this->disk->path($small), $maxWidth, $maxHeight);

        return $size === null ? $image : [...$image, 'url' => $this->disk->url($small), ...$size];
    }

    /**
     * As in version 3: "cover_t.jpg" beside "cover.jpg".
     *
     * @param  array<string, mixed>  $file
     */
    private static function smallName(array $file): string
    {
        ['filename' => $name, 'extension' => $extension] = pathinfo($file['uploadName']) + ['extension' => ''];

        return $file['thumbnailName'] ?? "{$name}_t.$extension";
    }

    private function path(Context|Site $owner, string $name): string
    {
        return ($owner instanceof Site ? 'site' : $this->application->context()->directory."/$owner->id")."/$this->folder".basename($name);
    }
}
