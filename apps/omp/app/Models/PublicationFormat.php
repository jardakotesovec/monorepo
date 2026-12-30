<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Pkp\Core\Casts\WebAddress;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Fields\Field;
use Pkp\Core\Files\StoredFiles;
use Pkp\Core\Models\Concerns\HasSettings;
use Pkp\Core\Models\Concerns\HasUrlPath;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;

/**
 * One form in which a book can be had, e.g. "PDF" or "Paperback": files, a link to another site, or something printed
 * that is only described. A digital one can have a file for each chapter.
 */
final class PublicationFormat extends Model
{
    use HasFactory, HasSettings, HasUrlPath;

    protected $primaryKey = 'publication_format_id';

    /** What describes it as a product for the book trade. A new version gets copies. */
    public const array PRODUCT_PARTS = ['identificationCodes', 'publicationDates', 'salesRights', 'markets'];

    /** What else ONIX says about it. Codes, numbers and measures, see SaveProductRequest. */
    public const array PRODUCT_COLUMNS = [
        'product_composition_code', 'product_form_detail_code', 'product_availability_code', 'returnable_indicator_code',
        'technical_protection_code', 'country_manufacture_code', 'imprint', 'file_size', 'front_matter', 'back_matter',
        'height', 'height_unit_code', 'width', 'width_unit_code', 'thickness', 'thickness_unit_code', 'weight', 'weight_unit_code',
    ];

    /** What ONIX calls digital and printed: files to download, and a paperback. */
    public const string DIGITAL = 'DA';

    public const string PRINTED = 'BC';

    /** The column says that a format is printed if nobody says otherwise. */
    protected $attributes = ['physical_format' => false];

    protected function casts(): array
    {
        return [
            'seq' => 'float',
            'physical_format' => 'boolean',
            'is_approved' => 'boolean',
            'is_available' => 'boolean',
            'remote_url' => WebAddress::class,
        ];
    }

    public static function fields(): array
    {
        return [
            Field::string('name')->localized()->rules('required', 'max:255'),
            Field::string('publisher_id')->storedAs('pub-id::publisher-id'),
        ];
    }

    /** @return HasMany<self, Publication> `$publication->publicationFormats` */
    public static function of(Publication $publication): HasMany
    {
        return $publication->hasMany(self::class, 'publication_id')->chaperone('publication')->orderBy('seq');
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

    /** @return MorphMany<SubmissionFile, $this> */
    public function files(): MorphMany
    {
        return $this->morphMany(SubmissionFile::class, 'owner', 'assoc_type', 'assoc_id')->chaperone('owner')
            ->where('file_stage', FileStage::Galley)->orderBy('submission_file_id');
    }

    /** @return Builder<SubmissionFile> those of all formats of the version */
    public static function filesOf(Publication $publication): Builder
    {
        return SubmissionFile::query()->where('file_stage', FileStage::Galley)
            ->whereMorphRelation('owner', self::class, 'publication_id', $publication->id);
    }

    /** @return HasMany<IdentificationCode, $this> */
    public function identificationCodes(): HasMany
    {
        return $this->hasMany(IdentificationCode::class, 'publication_format_id')->orderBy('identification_code_id');
    }

    /** @param string $type of list 5 of ONIX, each at most once */
    public function code(string $type): ?string
    {
        return $this->identificationCodes->firstWhere('code', $type)?->value;
    }

    /** @return HasMany<PublicationDate, $this> */
    public function publicationDates(): HasMany
    {
        return $this->hasMany(PublicationDate::class, 'publication_format_id')->orderBy('publication_date_id');
    }

    /** @return HasMany<SalesRights, $this> */
    public function salesRights(): HasMany
    {
        return $this->hasMany(SalesRights::class, 'publication_format_id')->orderBy('sales_rights_id');
    }

    /** @return HasMany<Market, $this> */
    public function markets(): HasMany
    {
        return $this->hasMany(Market::class, 'publication_format_id')->orderBy('market_id');
    }

    public function isRemote(): bool
    {
        return filled($this->remote_url);
    }

    /** Whether readers get to see it. Version 3 had two switches for this, here they are one. */
    public function isOffered(): bool
    {
        return $this->is_available && $this->is_approved;
    }

    /** With only one of the two switches of version 3 on, so that readers do not see it. */
    public function isHalfOffered(): bool
    {
        return $this->is_available !== $this->is_approved;
    }

    /** Of all files that readers can have, in megabytes as ONIX wants it. */
    public function sizeOfFiles(): float
    {
        $bytes = $this->files->reject(fn (SubmissionFile $file) => $file->direct_sales_price === null)
            ->sum(fn (SubmissionFile $file) => app(StoredFiles::class)->size($file->file));

        return round($bytes / 1024 ** 2, 3);
    }

    /** The page that shows a file or, if nothing shows this type, sends it. Needs the publication with its submission and press. */
    public function fileUrl(SubmissionFile $file): string
    {
        return $this->address('view', $file);
    }

    /**
     * Sends the file itself, or one that it refers to, such as a picture.
     *
     * @param  bool  $inline  to open it in the browser
     */
    public function downloadUrl(SubmissionFile $file, bool $inline = false): string
    {
        return $this->address('download', $file).($inline ? '?inline=1' : '');
    }

    private function address(string $page, SubmissionFile $file): string
    {
        $address = str_replace('/catalog/book/', "/catalog/$page/", $this->publication->url());

        return "$address/{$this->urlId()}/$file->submission_file_id";
    }
}
