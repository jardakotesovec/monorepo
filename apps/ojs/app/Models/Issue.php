<?php

namespace App\Models;

use App\Enums\IssueAccess;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasNotifications;
use Pkp\Core\Models\Concerns\HasSettings;
use Pkp\Core\Models\Concerns\HasUrlPath;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Rules\LocaleCode;

/** What a journal publishes together, e.g. "Vol. 1 No. 2 (2014)". */
final class Issue extends Model
{
    use HasFactory, HasNotifications, HasSettings, HasUrlPath;

    public const CREATED_AT = null;

    public const UPDATED_AT = 'last_modified';

    public $timestamps = true;

    protected $primaryKey = 'issue_id';

    protected function casts(): array
    {
        return [
            'volume' => 'integer',
            'year' => 'integer',
            'published' => 'boolean',
            'date_published' => 'datetime',
            'date_notified' => 'datetime',
            'date_open_access_notified' => 'datetime',
            'access_status' => IssueAccess::class,
            'open_access_date' => 'datetime',
            'show_volume' => 'boolean',
            'show_number' => 'boolean',
            'show_year' => 'boolean',
            'show_title' => 'boolean',
        ];
    }

    public static function fields(): array
    {
        return [
            Field::string('title')->localized(),
            Field::html('description')->localized(),
            Field::string('cover_image')->localized()->readOnly()->description('Name of the file in the public folder of the journal.'),
            Field::string('cover_image_alt_text')->localized(),
            Field::string('publisher_id')->storedAs('pub-id::publisher-id'),

            // Name of the journal at the time of publication, kept when it is renamed.
            Field::string('journal_name')->storedAs('contextName')->localized()->readOnly(),
            Field::string('journal_abbreviation')->storedAs('contextAbbreviation')->localized()->readOnly(),
            Field::string('journal_primary_locale')->storedAs('contextPrimaryLocale')->rules(new LocaleCode)->readOnly(),
            Field::string('publisher')->readOnly(),
            Field::string('publisher_location')->readOnly(),
            Field::string('online_issn')->readOnly(),
            Field::string('print_issn')->readOnly(),
        ];
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('published', 1);
    }

    /**
     * In the order set by the journal, otherwise the current issue and then the
     * newest first. Issues added after the order was set come before the others.
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $position = '(select seq from custom_issue_orders where custom_issue_orders.issue_id = issues.issue_id)';

        $query->orderByRaw("$position is null desc")
            ->orderByRaw($position)
            ->orderByRaw('case when issues.issue_id = (select current_issue_id from journals where journals.journal_id = issues.journal_id) then 0 else 1 end')
            ->orderByDesc('date_published')
            ->orderByDesc('issue_id');
    }

    /** @return HasMany<self, Journal> `$journal->issues` */
    public static function of(Journal $journal): HasMany
    {
        return $journal->hasMany(self::class, 'journal_id');
    }

    /** @return BelongsTo<self, Journal> `$journal->currentIssue` */
    public static function currentOf(Journal $journal): BelongsTo
    {
        return $journal->belongsTo(self::class, 'current_issue_id');
    }

    /**
     * `$journal->customIssueOrder`: those whose place among the back issues was set by hand. For reading use ordered().
     *
     * @return BelongsToMany<self, Journal>
     */
    public static function customOrderOf(Journal $journal): BelongsToMany
    {
        return $journal->belongsToMany(self::class, 'custom_issue_orders', 'journal_id', 'issue_id')->withPivot('seq')->orderByPivot('seq');
    }

    /** @return BelongsTo<self, Publication> `$publication->issue` */
    public static function ofPublication(Publication $publication): BelongsTo
    {
        return $publication->belongsTo(self::class, 'issue_id');
    }

    /** @return HasOne<self, Doi> `$doi->issue` */
    public static function ofDoi(Doi $doi): HasOne
    {
        return $doi->hasOne(self::class, 'doi_id');
    }

    /** @return BelongsTo<Journal, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'journal_id');
    }

    /** @return HasMany<Publication, $this> */
    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class, 'issue_id');
    }

    /**
     * Those with a version in this issue, whatever its state. For the table of contents see IssueContents.
     *
     * @return HasManyThrough<Submission, Publication, $this>
     */
    public function submissions(): HasManyThrough
    {
        return $this->hasManyThrough(Submission::class, Publication::class, 'issue_id', 'submission_id', 'issue_id', 'submission_id');
    }

    /** @return HasMany<IssueGalley, $this> */
    public function galleys(): HasMany
    {
        return $this->hasMany(IssueGalley::class, 'issue_id')->chaperone('issue')->orderBy('seq');
    }

    /** @return HasMany<IssueFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(IssueFile::class, 'issue_id');
    }

    /** @return BelongsTo<Doi, $this> */
    public function doi(): BelongsTo
    {
        return $this->belongsTo(Doi::class, 'doi_id');
    }

    /**
     * Sections in the table of contents, if their order differs from that of the journal.
     *
     * @return BelongsToMany<Section, $this>
     */
    public function customSectionOrder(): BelongsToMany
    {
        return $this->belongsToMany(Section::class, 'custom_section_orders', 'issue_id', 'section_id')
            ->withPivot('seq')
            ->orderByPivot('seq');
    }

    /**
     * The cover in exactly this language, or the best one for the present reader, as PublicFiles takes it.
     *
     * @return array{uploadName: string, altText: string|null}|null
     */
    public function cover(?string $locale = null): ?array
    {
        $locale ??= $this->cover_image->bestLocale() ?? app()->getLocale();
        $file = $this->cover_image->in($locale);

        return filled($file) ? ['uploadName' => $file, 'altText' => $this->cover_image_alt_text->in($locale)] : null;
    }

    /** The page with its table of contents. Needs the journal. */
    public function url(): string
    {
        return url("{$this->context->path}/issue/view/{$this->urlId()}");
    }

    /** Free to read for everybody, now. */
    public function isOpenAccess(): bool
    {
        return $this->access_status === IssueAccess::Open || ($this->open_access_date?->isPast() ?? false);
    }

    /** E.g. "Vol. 1 No. 2 (2014): Title", with the parts that are switched on for this issue. */
    public function identification(?string $locale = null): string
    {
        $title = $this->show_title ? (string) $this->title->best($locale) : '';
        $series = $this->series($locale);

        return match (true) {
            $title === '' => $series ?: $this->describeSeries(true, true, true, $locale),
            $series === '' => $title,
            default => "$series: $title",
        };
    }

    /** E.g. "Vol. 1 No. 2 (2014)". Empty if nothing of it is switched on. */
    public function series(?string $locale = null): string
    {
        return $this->describeSeries($this->show_volume, $this->show_number, $this->show_year, $locale);
    }

    /** Null if the journal does not show it. */
    public function shownVolume(): ?int
    {
        return $this->show_volume ? $this->volume : null;
    }

    /** Null if the journal does not show it. */
    public function shownNumber(): ?string
    {
        return $this->show_number ? $this->number : null;
    }

    /** E.g. "Vol. 1 No. 2", for pages that show the year apart. Empty if both are switched off. */
    public function volumeAndNumber(): string
    {
        return $this->describeSeries($this->show_volume, $this->show_number, false, null);
    }

    private function describeSeries(?bool $volume, ?bool $number, ?bool $year, ?string $locale): string
    {
        $parts = [];

        if ($volume && filled($this->volume)) {
            $parts[] = __('issue.vol', [], $locale)." {$this->volume}";
        }

        if ($number && filled($this->number)) {
            $parts[] = __('issue.no', [], $locale)." {$this->number}";
        }

        if ($year && filled($this->year)) {
            $parts[] = $parts === [] ? (string) $this->year : "({$this->year})";
        }

        return implode(' ', $parts);
    }
}
