<?php

namespace Pkp\Galleys;

use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Casts\WebAddress;
use Pkp\Core\Fields\Field;
use Pkp\Core\Files\OwnsOneFile;
use Pkp\Core\Models\Concerns\HasSettings;
use Pkp\Core\Models\Concerns\HasUrlPath;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Galleys\Database\Factories\GalleyFactory;

/**
 * One form in which a publication can be read, e.g. "PDF". Readers get either a
 * file or a link to another site. A link can have a file too, which is there
 * again when the link is taken away.
 */
#[UseFactory(GalleyFactory::class)]
final class Galley extends Model implements OwnsOneFile
{
    use HasFactory, HasSettings, HasUrlPath;

    protected $table = 'publication_galleys';

    protected $primaryKey = 'galley_id';

    /** It is there instead of a link. */
    public function takeFile(SubmissionFile $file): void
    {
        $this->update(['submission_file_id' => $file->id, 'remote_url' => null]);
    }

    protected function casts(): array
    {
        return [
            'seq' => 'float',
            'is_approved' => 'boolean',
            'remote_url' => WebAddress::class,
        ];
    }

    public static function fields(): array
    {
        return [
            Field::string('publisher_id')->storedAs('pub-id::publisher-id'),
        ];
    }

    /** @return HasMany<self, Publication> `$publication->galleys` */
    public static function of(Publication $publication): HasMany
    {
        return $publication->hasMany(self::class, 'publication_id')->chaperone('publication')->orderBy('seq');
    }

    /** @return HasMany<self, SubmissionFile> `$file->galleys` */
    public static function ofFile(SubmissionFile $file): HasMany
    {
        return $file->hasMany(self::class, 'submission_file_id');
    }

    /** @return HasMany<self, Doi> `$doi->galleys` */
    public static function ofDoi(Doi $doi): HasMany
    {
        return $doi->hasMany(self::class, 'doi_id');
    }

    /** @return BelongsTo<Publication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class, 'publication_id');
    }

    /** @return BelongsTo<SubmissionFile, $this> */
    public function submissionFile(): BelongsTo
    {
        return $this->belongsTo(SubmissionFile::class, 'submission_file_id');
    }

    /** @return BelongsTo<Doi, $this> */
    public function doi(): BelongsTo
    {
        return $this->belongsTo(Doi::class, 'doi_id');
    }

    /** The page that shows it, or the way to it on another site. Needs the publication with its submission and context. */
    public function url(): string
    {
        return "{$this->publication->url()}/{$this->urlId()}";
    }

    /**
     * Sends the file itself, or one that it refers to, such as a picture: `article/download/…`. The page shows or offers it.
     *
     * @param  bool  $inline  to open it in the browser
     */
    public function downloadUrl(?SubmissionFile $file = null, bool $inline = false): string
    {
        $view = ApplicationDefinition::current()->workPath();
        $address = str_replace("/$view/", '/'.dirname($view).'/download/', $this->publication->url())."/{$this->urlId()}";

        return $address.($file === null ? '' : "/$file->submission_file_id").($inline ? '?inline=1' : '');
    }

    public function isRemote(): bool
    {
        return filled($this->remote_url);
    }

    /** Of the file that readers get, null for a link. Needs `submissionFile.file`. */
    public function mimetype(): ?string
    {
        return $this->isRemote() ? null : $this->submissionFile?->file?->mimetype;
    }

    /** Data sets and the like, which readers find apart from the work. */
    public function isSupplementary(): bool
    {
        return ! $this->isRemote() && $this->submissionFile?->genre?->supplementary === true;
    }

    /** Whether readers can open it. Images and styles of an HTML galley are not galleys for them. */
    public function isListed(): bool
    {
        return $this->isRemote() || ($this->submissionFile !== null && ! $this->submissionFile->genre?->dependent);
    }
}
