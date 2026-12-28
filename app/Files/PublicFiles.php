<?php

namespace App\Files;

use App\Models\Journal;
use App\Models\Site;
use App\Models\TemporaryFile;
use App\Models\User;
use Illuminate\Container\Attributes\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Files for everybody that belong to a journal or to the site: logos, covers,
 * style sheets. Their addresses are on other sites and in texts, so the
 * directories stay as they are.
 *
 * What add() gives is stored in a setting, and the other methods take it.
 */
final readonly class PublicFiles
{
    public const array IMAGE_TYPES = [...TextImages::TYPES, 'image/vnd.microsoft.icon' => 'ico', 'image/x-icon' => 'ico'];

    /** @param string $folder below the directory of the owner, see in() */
    public function __construct(#[Storage('public')] private Filesystem $disk, private Uploads $uploads, private string $folder = '') {}

    /** The same for files in a subdirectory, e.g. `$files->in('announcements')->url($journal, $image)`. */
    public function in(string $folder): self
    {
        return new self($this->disk, $this->uploads, "$folder/");
    }

    /**
     * Take over an upload. The file goes again if the transaction fails.
     *
     * @param  string  $name  what it is, e.g. pageHeaderLogoImageEn
     * @param  string|null  $extension  only for what is not an image. Check the type of the upload before
     * @return array<string, mixed>
     */
    public function add(Journal|Site $owner, TemporaryFile $upload, string $name, ?string $extension = null): array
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
    public function replace(Journal|Site $owner, ?array $current, ?array $new, string $name, User $user, ?string $extension = null): ?array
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
    public function delete(Journal|Site $owner, ?array $file): void
    {
        if (isset($file['uploadName'])) {
            DB::afterCommit(fn () => $this->disk->delete($this->path($owner, $file['uploadName'])));
        }
    }

    /** @param array<string, mixed>|null $file */
    public function url(Journal|Site $owner, ?array $file): ?string
    {
        return isset($file['uploadName']) ? $this->disk->url($this->path($owner, $file['uploadName'])) : null;
    }

    /**
     * For the API.
     *
     * @param  array<string, mixed>|null  $file
     * @return array{name: string, url: string|null, width: int|null, height: int|null, altText: string|null}|null
     */
    public function describe(Journal|Site $owner, ?array $file): ?array
    {
        return isset($file['uploadName']) ? [
            'name' => $file['name'] ?? $file['originalFilename'] ?? $file['uploadName'],
            'url' => $this->url($owner, $file),
            'width' => $file['width'] ?? null,
            'height' => $file['height'] ?? null,
            'altText' => $file['altText'] ?? null,
        ] : null;
    }

    private function path(Journal|Site $owner, string $name): string
    {
        return ($owner instanceof Site ? 'site' : "journals/$owner->id")."/$this->folder".basename($name);
    }
}
