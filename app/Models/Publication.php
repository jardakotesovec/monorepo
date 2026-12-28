<?php

namespace App\Models;

use App\Enums\ContributorType;
use App\Enums\IssueAssignment;
use App\Enums\PublicationAccess;
use App\Enums\PublicationStatus;
use App\Enums\UpdateType;
use App\Enums\VersionStage;
use App\Enums\VocabularyType;
use App\Fields\Field;
use App\Fields\Stores\PublicationTerms;
use App\Models\Concerns\HasNotifications;
use App\Models\Concerns\HasSettings;
use App\Rules\LocaleCode;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** One version of a submission: its metadata, contributors and galleys. */
final class Publication extends Model
{
    use HasFactory, HasNotifications, HasSettings;

    /** What somebody writes in several languages. */
    private const array TEXTS = [
        'title', 'subtitle', 'prefix', 'abstract', 'plain_language_summary', 'coverage', 'rights', 'source', 'type',
        'data_availability', 'funding_statement', 'summary_of_changes', 'copyright_holder',
    ];

    protected $primaryKey = 'publication_id';

    protected function casts(): array
    {
        return [
            'access_status' => PublicationAccess::class,
            'date_published' => 'date',
            'last_modified' => 'datetime',
            'created_at' => 'datetime',
            'seq' => 'float',
            'status' => PublicationStatus::class,
            'version_stage' => VersionStage::class,
            'update_type' => UpdateType::class,
        ];
    }

    public static function fields(): array
    {
        return [
            Field::inlineHtml('title')->localized()->rules('max:65535'),
            Field::inlineHtml('subtitle')->localized(),
            Field::string('prefix')->localized()->description('A leading article that is ignored when sorting, e.g. "The".'),
            Field::html('abstract')->localized(),
            Field::html('plain_language_summary')->localized(),
            Field::string('coverage')->localized(),
            Field::string('rights')->localized(),
            Field::string('source')->localized(),
            Field::string('type')->localized(),
            Field::html('data_availability')->localized(),
            Field::html('funding_statement')->localized(),
            Field::html('summary_of_changes')->localized(),

            self::termsField('keywords', VocabularyType::Keywords),
            self::termsField('subjects', VocabularyType::Subjects),
            self::termsField('disciplines', VocabularyType::Disciplines),
            self::termsField('supporting_agencies', VocabularyType::SupportingAgencies),

            Field::string('copyright_holder')->localized(),
            Field::integer('copyright_year')->rules('min:0', 'max:9999'),
            Field::string('license_url')->rules('url:http,https'),

            Field::object('cover_image')->localized()->readOnly(),
            Field::string('pages'),
            Field::string('article_number'),
            Field::boolean('hide_author')->default(false),
            Field::boolean('jats_public_visibility')->default(false),
            Field::string('publisher_id')->storedAs('pub-id::publisher-id'),

            Field::enum('issue_assignment', IssueAssignment::class)->readOnly()->description('What the editor chose. Read it with issueAssignment().'),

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

    private static function termsField(string $name, VocabularyType $type): Field
    {
        return Field::list($name, [
            'name' => ['required', 'string'],
            'source' => ['nullable', 'string'],
            'identifier' => ['nullable', 'string'],
        ])->localized()->storedIn(new PublicationTerms($type));
    }

    /** As readers see the versions, the last one last: by stage, those without one first, and by number. */
    #[Scope]
    protected function versionOrder(Builder $query): void
    {
        foreach (self::versionRankSql('publications') as $part) {
            $query->orderByRaw($part);
        }
    }

    /**
     * What versionOrder() goes by, to compare versions in a query.
     *
     * @return list<literal-string>
     */
    public static function versionRankSql(string $table): array
    {
        return [
            "case $table.version_stage when 'AO' then 1 when 'PMUR' then 2 when 'VoR' then 3 else 0 end",
            "coalesce($table.version_major, 0)",
            "coalesce($table.version_minor, 0)",
            "$table.publication_id",
        ];
    }

    // Place

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class, 'submission_id');
    }

    /**
     * The version that this one was made from.
     *
     * @return BelongsTo<self, $this>
     */
    public function sourcePublication(): BelongsTo
    {
        return $this->belongsTo(self::class, 'source_publication_id');
    }

    /** @return BelongsTo<Issue, $this> */
    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class, 'issue_id');
    }

    /** @return BelongsTo<Section, $this> */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    /** @return BelongsToMany<Category, $this> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'publication_categories', 'publication_id', 'category_id');
    }

    // Metadata

    /** @return HasMany<Contributor, $this> */
    public function contributors(): HasMany
    {
        return $this->hasMany(Contributor::class, 'publication_id')->orderBy('seq');
    }

    /** @return BelongsTo<Contributor, $this> */
    public function primaryContact(): BelongsTo
    {
        return $this->belongsTo(Contributor::class, 'primary_contact_id');
    }

    /** @return HasMany<Citation, $this> */
    public function citations(): HasMany
    {
        return $this->hasMany(Citation::class, 'publication_id')->orderBy('seq');
    }

    /** @return HasMany<DataCitation, $this> */
    public function dataCitations(): HasMany
    {
        return $this->hasMany(DataCitation::class, 'publication_id')->orderBy('seq')->orderBy('data_citation_id');
    }

    /**
     * Load this for a list of publications whose keywords, subjects, disciplines or supporting agencies are read.
     *
     * @return HasMany<TermRow, $this>
     */
    public function termRows(): HasMany
    {
        return $this->newHasMany(TermRow::ofPublications($this->getMorphClass()), $this, 'controlled_vocabs.assoc_id', 'publication_id');
    }

    /** @return MorphMany<Vocabulary, $this> */
    public function vocabularies(): MorphMany
    {
        return $this->morphMany(Vocabulary::class, 'owner', 'assoc_type', 'assoc_id');
    }

    /** @return BelongsTo<Doi, $this> */
    public function doi(): BelongsTo
    {
        return $this->belongsTo(Doi::class, 'doi_id');
    }

    // Files

    /** @return HasMany<Galley, $this> */
    public function galleys(): HasMany
    {
        return $this->hasMany(Galley::class, 'publication_id')->chaperone('publication')->orderBy('seq');
    }

    /**
     * Media, JATS and body text. The files of the galleys belong to the galleys.
     *
     * @return MorphMany<SubmissionFile, $this>
     */
    public function files(): MorphMany
    {
        return $this->morphMany(SubmissionFile::class, 'owner', 'assoc_type', 'assoc_id');
    }

    /** @return HasMany<SubmissionFulltext, $this> */
    public function fulltexts(): HasMany
    {
        return $this->hasMany(SubmissionFulltext::class, 'publication_id');
    }

    // Readers

    /**
     * What readers wrote about this version.
     *
     * @return HasMany<UserComment, $this>
     */
    public function userComments(): HasMany
    {
        return $this->hasMany(UserComment::class, 'publication_id');
    }

    // State

    public function isPublished(): bool
    {
        return $this->status === PublicationStatus::Published;
    }

    /** The choice of the editor as far as it is still true. Null if there is none yet. */
    public function issueAssignment(): ?IssueAssignment
    {
        return match (true) {
            $this->issue_id === null => $this->isPublished() || $this->issue_assignment === IssueAssignment::NoIssue ? IssueAssignment::NoIssue : null,
            $this->issue->published => IssueAssignment::PublishedIssue,
            $this->isPublished() || $this->issue_assignment === IssueAssignment::BeforeIssue => IssueAssignment::BeforeIssue,
            default => IssueAssignment::WithIssue,
        };
    }

    /**
     * The languages in which it can have metadata, that of the submission first.
     *
     * @return list<string>
     */
    public function languages(): array
    {
        $submission = $this->submission;

        return array_values(array_unique([
            ...$submission->metadataLocales(),
            // The journal may have stopped using a language since.
            ...$this->languagesOf(self::TEXTS),
        ]));
    }

    /** E.g. "Version of Record 1.0". */
    public function versionName(): string
    {
        return $this->version_stage === null
            ? __('publication.versionStage.unassignedVersion', ['publicationCreatedDate' => $this->created_at->format('Y-m-d')])
            : __('publication.versionStage.display', [
                'stage' => $this->version_stage->label(),
                'majorNumbering' => $this->version_major,
                'minorNumbering' => $this->version_minor,
            ]);
    }

    /** @return array{int, int, int} the same order as versionOrder(), to compare versions that are loaded */
    public function versionRank(): array
    {
        return [$this->version_stage?->order() ?? 0, (int) $this->version_major, (int) $this->version_minor];
    }

    /** Prefix and title as HTML, e.g. "The Origin of Species". */
    public function mainTitle(?string $locale = null): string
    {
        $locale = $this->title->bestLocale($locale);

        return $locale === null ? '' : trim(e($this->prefix->in($locale) ?? '').' '.$this->title->in($locale));
    }

    /** Prefix, title and subtitle as HTML, e.g. "The Origin of Species: By Means of Natural Selection". */
    public function fullTitle(?string $locale = null): string
    {
        // All parts have to come from the same language.
        $locale = $this->title->bestLocale($locale);

        if ($locale === null) {
            return '';
        }

        $title = $this->mainTitle($locale);
        $subtitle = $this->subtitle->in($locale);

        return match (true) {
            blank($subtitle) => $title,
            preg_match('/[?!\/&]$/', $title) === 1 => "$title $subtitle",
            default => "$title: $subtitle",
        };
    }

    /**
     * For lists of articles, e.g. "Ana Silva (Author); Bo Chen (Author, Translator)".
     * Contributors can be left out there. The page of the article names all. Needs their roles.
     */
    public function authorNames(): string
    {
        return $this->contributors
            ->where('include_in_browse', true)
            ->map(fn (Contributor $contributor) => $contributor->name().($contributor->roles->isEmpty()
                ? ''
                : ' ('.$contributor->roles->map(fn (ContributorRole $role) => (string) $role->name)->implode(__('common.commaListSeparator')).')'))
            ->implode(__('common.semicolonListSeparator'));
    }

    /**
     * Where it is read. The current version has the short address of the
     * article, others say which one they are. Needs the submission and its journal.
     */
    public function url(): string
    {
        $submission = $this->submission;
        $path = $this->id === $submission->current_publication_id
            ? (filled($this->url_path) ? $this->url_path : $submission->id)
            : "$submission->id/version/$this->id";

        return url("{$submission->journal->path}/article/view/$path");
    }

    /** @return array{string, string}|null the first and the last page, e.g. of "10–18" */
    public function pageRange(): ?array
    {
        $pages = preg_split('/\s*[-–—,;]\s*/u', preg_replace('/^pp?\.?\s*/i', '', trim((string) $this->pages)), flags: PREG_SPLIT_NO_EMPTY);

        return $pages === [] ? null : [$pages[0], $pages[count($pages) - 1]];
    }

    /** The cover for the present reader, as PublicFiles takes it. */
    public function cover(): ?array
    {
        return $this->cover_image->best();
    }

    /** The family name of the first contributor, e.g. "Silva et al.". */
    public function authorsShort(): string
    {
        $first = $this->contributors->first();

        if ($first === null) {
            return '';
        }

        $name = $first->contributor_type === ContributorType::Person ? ($first->family_name->best() ?: $first->name()) : $first->name();

        return $this->contributors->count() > 1 ? __('submission.shortAuthor', ['author' => $name]) : $name;
    }
}
