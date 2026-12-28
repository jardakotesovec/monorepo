<?php

namespace App\Models;

use App\Fields\Field;
use App\Models\Concerns\HasSettings;
use App\Models\Concerns\HasUrlPath;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One form in which a publication can be read, e.g. "PDF". Readers get either a
 * file or a link to another site. A link can have a file too, which is there
 * again when the link is taken away.
 */
final class Galley extends Model
{
    use HasFactory, HasSettings, HasUrlPath;

    protected $table = 'publication_galleys';

    protected $primaryKey = 'galley_id';

    protected function casts(): array
    {
        return [
            'seq' => 'float',
            'is_approved' => 'boolean',
        ];
    }

    public static function fields(): array
    {
        return [
            Field::string('publisher_id')->storedAs('pub-id::publisher-id'),
            Field::string('generated_from')->readOnly()->description('"editor" if the galley was made from the body text.'),
        ];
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

    /** The page that shows it, or the way to it on another site. Needs the publication with its submission and journal. */
    public function url(): string
    {
        return "{$this->publication->url()}/{$this->urlId()}";
    }

    /**
     * Sends the file itself, or one that it refers to, such as a picture. The page shows or offers it.
     *
     * @param  bool  $inline  to open it in the browser
     */
    public function downloadUrl(?SubmissionFile $file = null, bool $inline = false): string
    {
        $address = str_replace('/article/view/', '/article/download/', $this->publication->url())."/{$this->urlId()}";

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

    /** Data sets and the like, which readers find apart from the article. */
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
