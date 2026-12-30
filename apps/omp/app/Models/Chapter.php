<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;

/**
 * A chapter of one version of a book.
 *
 * Its source is the same chapter in the version for which it was written. Its address has this number, so it is the same in
 * all later versions.
 */
final class Chapter extends Model
{
    use HasFactory, HasSettings;

    protected $table = 'submission_chapters';

    protected $primaryKey = 'chapter_id';

    protected function casts(): array
    {
        return ['seq' => 'float'];
    }

    public static function fields(): array
    {
        return [
            Field::string('title')->localized()->rules('required', 'max:65535'),
            Field::string('subtitle')->localized(),
            Field::html('abstract')->localized(),
            Field::string('pages')->rules('max:255'),
            Field::date('publication_date')->storedAs('datePublished')->description('If it is another one than that of the book.'),
            Field::string('license_url')->rules('url:http,https', 'max:2047'),
            Field::boolean('has_page')->storedAs('isPageEnabled')->default(false)->description('Whether it has a page of its own for readers. One with a DOI always has, see isPage().'),
            Field::string('publisher_id')->storedAs('pub-id::publisher-id'),
        ];
    }

    /** @return HasMany<self, Publication> `$publication->chapters` */
    public static function of(Publication $publication): HasMany
    {
        return $publication->hasMany(self::class, 'publication_id')->chaperone('publication')->orderBy('seq');
    }

    /** @return HasMany<self, Publication> `$publication->chaptersWithPage`. Only these get a DOI, the others may have one from before */
    public static function withPage(Publication $publication): HasMany
    {
        return self::of($publication)->where(fn (Builder $chapters) => $chapters
            ->whereNotNull('doi_id')
            ->orWhereHas('settingRows', fn (Builder $rows) => $rows->where('setting_name', 'isPageEnabled')->where('setting_value', '1')));
    }

    /** @return BelongsTo<Publication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class, 'publication_id');
    }

    /** @return BelongsTo<Doi, $this> */
    public function doi(): BelongsTo
    {
        return $this->belongsTo(Doi::class, 'doi_id');
    }

    /** @return BelongsToMany<Contributor, $this> those of the version who wrote it, in their order here */
    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Contributor::class, 'submission_chapter_authors', 'chapter_id', 'author_id')
            ->withPivot('seq', 'primary_contact')->orderByPivot('seq');
    }

    /** @param list<int> $contributorIds in the order in which readers see them */
    public function setAuthors(array $contributorIds): void
    {
        $this->authors()->sync(array_map(fn (int $position) => ['seq' => $position], array_flip($contributorIds)));
        $this->unsetRelation('authors');
    }

    /** Whether readers can open it by itself. */
    public function isPage(): bool
    {
        return $this->has_page || $this->doi_id !== null;
    }

    /** The same in all versions that have the chapter. */
    public function sourceId(): int
    {
        return $this->source_chapter_id ?? $this->id;
    }

    /** Of its page in this version. Needs the publication with its submission and press. */
    public function url(): string
    {
        return "{$this->publication->url()}/chapter/{$this->sourceId()}";
    }

    /** As the title of a book: no colon after a question. */
    public function fullTitle(?string $locale = null): string
    {
        $locale = $this->title->bestLocale($locale);

        if ($locale === null) {
            return '';
        }

        [$title, $subtitle] = [(string) $this->title->in($locale), $this->subtitle->in($locale)];

        return match (true) {
            blank($subtitle) => $title,
            preg_match('/[?!\/&]$/', $title) === 1 => "$title $subtitle",
            default => "$title: $subtitle",
        };
    }
}
