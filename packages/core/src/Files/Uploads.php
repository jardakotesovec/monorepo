<?php

namespace Pkp\Core\Files;

use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\User;

/**
 * Files that were uploaded and are not in use yet. A form sends its files
 * first and names their ids when it is saved. An upload belongs to the user
 * who sent it and is deleted after a day.
 */
final readonly class Uploads
{
    private const string DIRECTORY = 'temp';

    public function __construct(private Filesystem $disk, #[Config('pkp.upload_quota')] private int $quota) {}

    /** The largest file that PHP takes, in bytes. Null if there is no limit. */
    public static function maxSize(): ?int
    {
        $ofFile = ini_parse_quantity((string) ini_get('upload_max_filesize'));
        // A request with a file is a little larger than the file.
        $ofRequest = max(0, ini_parse_quantity((string) ini_get('post_max_size')) - 4096);

        return min(array_filter([$ofFile, $ofRequest]) ?: [0]) ?: null;
    }

    /** Whatever its size, one file is always possible when nothing else waits. */
    public function hasSpaceFor(User $user): bool
    {
        return TemporaryFile::query()->whereBelongsTo($user, 'user')->sum('file_size') < $this->quota * 1024 ** 2;
    }

    public function add(UploadedFile $file, User $user): TemporaryFile
    {
        $stored = Str::ulid()->toBase32();
        $this->disk->putFileAs(self::DIRECTORY, $file, $stored);

        return TemporaryFile::create([
            'user_id' => $user->id,
            'file_name' => $stored,
            'original_file_name' => FileName::clean($file->getClientOriginalName()),
            'file_type' => MimeType::of($file),
            'file_size' => $file->getSize(),
        ]);
    }

    /**
     * Take a file that the application itself has on the machine, e.g. out of
     * an import, so that it can be used like an upload. It belongs to nobody and
     * is moved: use it at once.
     */
    public function fromDisk(string $path, string $name): TemporaryFile
    {
        $upload = new TemporaryFile([
            'file_name' => Str::ulid()->toBase32(),
            'original_file_name' => FileName::clean($name),
            'file_type' => MimeType::fromPath($path, $name),
            'file_size' => filesize($path),
        ]);
        $stream = fopen($path, 'r');
        $this->disk->writeStream($this->path($upload), $stream);
        fclose($stream);
        unlink($path);

        return $upload;
    }

    public function find(int $id, User $user): ?TemporaryFile
    {
        return TemporaryFile::query()->where('user_id', $user->id)->find($id);
    }

    /** The path on the private disk, or on the machine for tools that need a real file. */
    public function path(TemporaryFile $upload, bool $absolute = false): string
    {
        return $absolute ? $this->disk->path($upload->path()) : $upload->path();
    }

    /** Copy the upload to its final place and forget it. */
    public function moveTo(TemporaryFile $upload, Filesystem $disk, string $path): void
    {
        $disk->writeStream($path, $this->disk->readStream($this->path($upload)));
        $this->delete($upload);
    }

    public function delete(TemporaryFile $upload): void
    {
        if (! $upload->exists) {
            $this->disk->delete($this->path($upload));

            return;
        }

        $upload->delete();
        // If what the upload was used for fails, it can be used again.
        DB::afterCommit(fn () => $this->disk->delete($this->path($upload)));
    }

    /** Forget what was uploaded more than a day ago and never used. */
    public function prune(): void
    {
        TemporaryFile::query()
            ->where('date_uploaded', '<', now()->subDay())
            ->lazyById(200, 'file_id')
            ->each($this->delete(...));
    }
}
