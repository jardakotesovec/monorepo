<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\MetadataRequirement;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;
use Pkp\Core\Rules\CountryCode;
use Pkp\Core\Rules\CurrencyCode;
use Pkp\Core\Rules\Issn;
use Pkp\Core\Rules\LocaleCode;

/**
 * Who publishes: a journal, a press or a preprint server. Its table is said in the ApplicationDefinition. These columns are in each:
 *
 * @property string $path
 * @property float $seq
 * @property string $primary_locale
 * @property bool $enabled
 */
final class Context extends Model
{
    use HasFactory, HasSettings;

    public function __construct(array $attributes = [])
    {
        $this->table = ApplicationDefinition::current()->context()->table;
        $this->primaryKey = ApplicationDefinition::current()->context()->key;

        parent::__construct($attributes);
    }

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'seq' => 'float'];
    }

    /** Contexts are addressed by their path, in the API and on the website. */
    public function getRouteKeyName(): string
    {
        return 'path';
    }

    /** Contexts in which people can make an account for themselves. */
    #[Scope]
    protected function acceptsRegistrations(Builder $query): void
    {
        $query->where('enabled', true)->whereNot(fn (Builder $closed) => $closed->whereField('disable_user_reg', true));
    }

    /**
     * Contexts whose issues and articles everybody can see. Pages of the whole site show nothing of the others: those
     * that are not enabled, only for readers who sign in, or published elsewhere.
     */
    #[Scope]
    protected function openToEverybody(Builder $query): void
    {
        $query->where('enabled', true)
            ->whereNot(fn (Builder $closed) => $closed->whereField('restrict_site_access', true))
            ->whereNot(fn (Builder $elsewhere) => $elsewhere->whereField('publishing_mode', PublishingMode::None));
    }

    /** Whether this is one of those of openToEverybody(). */
    public function isOpenToEverybody(): bool
    {
        return $this->enabled && ! $this->restrict_site_access && $this->publishing_mode !== PublishingMode::None;
    }

    public static function fields(): array
    {
        return [
            // Identity
            Field::string('name')->localized()->rules('required'),
            Field::string('acronym')->localized()->rules('required'),
            Field::string('abbreviation')->localized(),
            Field::html('description')->trusted()->localized(),
            Field::html('about')->trusted()->localized(),
            Field::string('online_issn')->rules(new Issn),
            Field::string('print_issn')->rules(new Issn),
            Field::string('publisher_institution'),
            Field::string('country')->rules('required', new CountryCode),
            Field::string('currency')->rules(new CurrencyCode),

            // Contact
            Field::string('contact_name')->rules('required'),
            Field::string('contact_email')->rules('required', 'email'),
            Field::string('contact_phone'),
            Field::string('contact_affiliation')->localized(),
            Field::string('mailing_address'),
            Field::string('support_name'),
            Field::string('support_email')->rules('email'),
            Field::string('support_phone'),

            // Website
            Field::string('theme_plugin_path')->default(config('pkp.theme')),
            Field::object('style_sheet'),
            Field::list('sidebar', ['string', 'max:255'])->default([]),
            Field::object('page_header_logo_image')->localized(),
            Field::object('homepage_image')->localized(),
            Field::object('favicon')->localized(),
            Field::object('context_thumbnail')->storedAs(ApplicationDefinition::current()->context()->thumbnail)->localized()
                ->description('For lists of contexts.'),
            Field::html('page_footer')->trusted()->localized(),
            Field::html('additional_home_content')->trusted()->localized(),
            Field::string('search_description')->localized(),
            Field::string('custom_headers')->localized(),
            Field::integer('items_per_page')->rules('min:1')->default(25),
            Field::html('reader_information')->trusted()->localized(),
            Field::html('author_information')->trusted()->localized(),
            Field::html('librarian_information')->trusted()->localized(),
            Field::html('privacy_statement')->trusted()->localized(),
            Field::html('open_access_policy')->trusted()->localized(),
            Field::html('editorial_history')->trusted()->localized(),
            Field::boolean('enable_announcements')->default(false),
            Field::html('announcements_introduction')->trusted()->localized(),
            Field::integer('num_announcements_homepage')->rules('min:0'),
            Field::boolean('enable_public_comments')->default(false),
            Field::string('date_format_short')->localized(),
            Field::string('date_format_long')->localized(),
            Field::string('time_format')->localized(),
            Field::string('datetime_format_short')->localized(),
            Field::string('datetime_format_long')->localized(),

            Field::boolean('is_being_deleted')->readOnly()->default(false),

            // Languages
            Field::list('supported_locales', [new LocaleCode])->default([]),
            Field::list('supported_form_locales', [new LocaleCode])->default([]),
            Field::list('supported_submission_locales', [new LocaleCode])->default([]),
            Field::list('supported_submission_metadata_locales', [new LocaleCode])->default([]),
            Field::list('supported_added_submission_locales', [new LocaleCode])->default([]),
            Field::string('supported_default_submission_locale')->rules(new LocaleCode),

            // Users and access
            Field::boolean('disable_user_reg')->default(false),
            Field::boolean('restrict_site_access')->default(false),
            Field::list('masthead_user_group_ids', ['integer'])->default([]),
            Field::boolean('enable_enrollment_masthead')->default(true),
            Field::boolean('enable_enrollment_masthead_reviewers')->default(false),
            Field::list('disable_bulk_email_user_groups', ['integer'])->default([]),

            // Submission
            Field::boolean('disable_submissions')->default(false),
            Field::boolean('submit_with_categories')->default(false),
            Field::html('author_guidelines')->trusted()->localized(),
            Field::html('submission_checklist')->trusted()->localized(),
            Field::html('copyright_notice')->trusted()->localized(),
            Field::html('begin_submission_help')->trusted()->localized(),
            Field::html('upload_files_help')->trusted()->localized(),
            Field::html('contributors_help')->trusted()->localized(),
            Field::html('details_help')->trusted()->localized(),
            Field::html('for_the_editors_help')->trusted()->localized(),
            Field::html('review_help')->trusted()->localized(),
            Field::html('reviewer_suggestions_help')->trusted()->localized(),

            // Metadata
            Field::enum('keywords', MetadataRequirement::class)->default(MetadataRequirement::Requested),
            Field::enum('subjects', MetadataRequirement::class)->default(MetadataRequirement::Off),
            Field::enum('disciplines', MetadataRequirement::class)->default(MetadataRequirement::Off),
            Field::enum('agencies', MetadataRequirement::class)->default(MetadataRequirement::Off),
            Field::enum('citations', MetadataRequirement::class)->default(MetadataRequirement::Requested),
            Field::enum('data_citations', MetadataRequirement::class)->default(MetadataRequirement::Off),
            Field::enum('funders', MetadataRequirement::class)->default(MetadataRequirement::Requested),
            Field::enum('coverage', MetadataRequirement::class)->default(MetadataRequirement::Off),
            Field::enum('rights', MetadataRequirement::class)->default(MetadataRequirement::Off),
            Field::enum('source', MetadataRequirement::class)->default(MetadataRequirement::Off),
            Field::enum('type', MetadataRequirement::class)->default(MetadataRequirement::Off),
            Field::enum('data_availability', MetadataRequirement::class)->default(MetadataRequirement::Off),
            Field::enum('funding_statement', MetadataRequirement::class)->default(MetadataRequirement::Off),
            Field::enum('plain_language_summary', MetadataRequirement::class)->default(MetadataRequirement::Off),
            Field::boolean('citations_metadata_lookup')->default(false),
            Field::boolean('funder_grant_validation')->default(false),

            // Review
            Field::enum('default_review_mode', ReviewMethod::class)->default(ReviewMethod::DoubleAnonymous),
            Field::boolean('default_review_public_visibility')->default(false),
            Field::integer('num_weeks_per_response')->rules('min:0')->default(4),
            Field::integer('num_weeks_per_review')->rules('min:0')->default(4),
            Field::integer('num_reviews_per_submission')->rules('min:0')->default(0),
            Field::integer('num_days_before_review_response_reminder_due')->rules('min:0'),
            Field::integer('num_days_after_review_response_reminder_due')->rules('min:0'),
            Field::integer('num_days_before_review_submit_reminder_due')->rules('min:0'),
            Field::integer('num_days_after_review_submit_reminder_due')->rules('min:0'),
            Field::html('review_guidelines')->trusted()->localized(),
            Field::html('competing_interests')->trusted()->localized(),
            Field::boolean('require_author_competing_interests')->default(false),
            Field::boolean('restrict_reviewer_file_access')->default(false),
            Field::boolean('reviewer_access_keys_enabled')->default(false),
            Field::boolean('show_ensuring_link')->default(false),
            Field::boolean('reviewer_suggestion_enabled')->default(false),

            // Email
            Field::html('email_signature')->trusted(),
            Field::string('envelope_sender')->rules('email'),
            Field::string('submission_acknowledgement')->rules('in:off,submittingAuthor,allAuthors')->default('allAuthors'),
            Field::boolean('copy_submission_ack_primary_contact')->default(false),
            Field::string('copy_submission_ack_address'),
            Field::boolean('notify_all_authors')->default(true),
            Field::boolean('editorial_stats_email')->default(true),

            // License
            Field::string('copyright_holder_type')->rules('in:author,context,other'),
            Field::string('copyright_holder_other')->localized(),
            Field::string('license_url')->rules('url:http,https'),
            Field::html('license_terms')->trusted()->localized(),

            // Distribution
            Field::boolean('enable_oai')->default(true),

            // Identifiers
            Field::boolean('enable_dois')->default(true),
            Field::string('doi_prefix')->rules('regex:/^10\.[0-9]{4,7}$/'),
            Field::string('doi_suffix_type')->default('default'),
            Field::string('doi_creation_time')->default('copyEditCreationTime'),
            Field::boolean('doi_versioning')->default(false),
            Field::string('registration_agency'),
            Field::boolean('automatic_doi_deposit')->default(false),

            // ORCID
            Field::boolean('orcid_enabled')->default(false),
            Field::string('orcid_api_type')->rules('in:publicProduction,publicSandbox,memberProduction,memberSandbox'),
            Field::string('orcid_client_id'),
            Field::string('orcid_client_secret')->encrypted()->hidden(),
            Field::string('orcid_city'),
            Field::string('orcid_log_level')->rules('in:ERROR,INFO')->default('ERROR'),
            Field::boolean('orcid_send_mail_to_authors_on_publication')->default(false),

            // Statistics
            // Without a value of its own the context follows the site, see geoLevel() and hasInstitutionStatistics().
            Field::string('enable_geo_usage_stats')->rules('in:disabled,country,country+region,country+region+city'),
            Field::boolean('enable_institution_usage_stats'),
            Field::boolean('is_sushi_api_public')->default(true),
        ];
    }

    // Content

    /** @return HasMany<Submission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class, 'context_id')->chaperone('context');
    }

    /** @return HasMany<Section, $this> */
    public function sections(): HasMany
    {
        return $this->hasMany(Section::class, ApplicationDefinition::current()->section()->contextKey);
    }

    /** @return HasMany<Category, $this> */
    public function categories(): HasMany
    {
        return $this->hasMany(Category::class, 'context_id');
    }

    /** @return HasMany<Doi, $this> */
    public function dois(): HasMany
    {
        return $this->hasMany(Doi::class, 'context_id');
    }

    // People

    /** @return HasMany<UserGroup, $this> */
    public function userGroups(): HasMany
    {
        return $this->hasMany(UserGroup::class, 'context_id');
    }

    /** @return HasMany<ContributorRole, $this> */
    public function contributorRoles(): HasMany
    {
        return $this->hasMany(ContributorRole::class, 'context_id');
    }

    /** @return HasMany<AutomaticAssignment, $this> */
    public function automaticAssignments(): HasMany
    {
        return $this->hasMany(AutomaticAssignment::class, 'context_id');
    }

    /** @return HasMany<Invitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class, 'context_id');
    }

    // Workflow

    /** @return HasMany<Genre, $this> */
    public function genres(): HasMany
    {
        return $this->hasMany(Genre::class, 'context_id')->chaperone('context')->orderBy('seq');
    }

    /**
     * Without those of single submissions.
     *
     * @return HasMany<LibraryFile, $this>
     */
    public function libraryFiles(): HasMany
    {
        return $this->hasMany(LibraryFile::class, 'context_id')->whereNull('submission_id')->chaperone('context');
    }

    /** @return MorphMany<ReviewForm, $this> */
    public function reviewForms(): MorphMany
    {
        return $this->morphMany(ReviewForm::class, 'context', 'assoc_type', 'assoc_id')->orderBy('seq');
    }

    /** @return HasMany<ReviewerRecommendation, $this> */
    public function reviewerRecommendations(): HasMany
    {
        return $this->hasMany(ReviewerRecommendation::class, 'context_id');
    }

    /** @return HasMany<EditorialTaskTemplate, $this> */
    public function taskTemplates(): HasMany
    {
        return $this->hasMany(EditorialTaskTemplate::class, 'context_id');
    }

    /**
     * Only what the context changed or added, see EmailTemplate::inUse().
     *
     * @return HasMany<EmailTemplate, $this>
     */
    public function emailTemplates(): HasMany
    {
        return $this->hasMany(EmailTemplate::class, 'context_id');
    }

    // Website

    /** @return MorphMany<Announcement, $this> */
    public function announcements(): MorphMany
    {
        return $this->morphMany(Announcement::class, 'context', 'assoc_type', 'assoc_id');
    }

    /** @return HasMany<AnnouncementType, $this> */
    public function announcementTypes(): HasMany
    {
        return $this->hasMany(AnnouncementType::class, 'context_id');
    }

    /** @return HasMany<Highlight, $this> */
    public function highlights(): HasMany
    {
        return $this->hasMany(Highlight::class, 'context_id')->orderBy('sequence');
    }

    /** @return HasMany<NavigationMenu, $this> */
    public function navigationMenus(): HasMany
    {
        return $this->hasMany(NavigationMenu::class, 'context_id');
    }

    /** @return HasMany<NavigationMenuItem, $this> */
    public function navigationMenuItems(): HasMany
    {
        return $this->hasMany(NavigationMenuItem::class, 'context_id');
    }

    /** @return HasMany<ToolRun, $this> */
    public function toolRuns(): HasMany
    {
        return $this->hasMany(ToolRun::class, 'context_id');
    }

    /** @return HasMany<UserComment, $this> */
    public function userComments(): HasMany
    {
        return $this->hasMany(UserComment::class, 'context_id');
    }

    /** The site can keep the reports of all contexts. */
    public function hasPublicCounterReports(): bool
    {
        return Site::current()->is_sushi_api_public && $this->is_sushi_api_public;
    }

    /** How exactly it is recorded where readers come from, one of Site::geoLevels(). As the site, unless the context wants less. */
    public function geoLevel(): string
    {
        $levels = Site::current()->geoLevels();

        return in_array($this->enable_geo_usage_stats, $levels, true) ? $this->enable_geo_usage_stats : array_last($levels);
    }

    /** Whether readers from institutions are counted for these. As the site, unless the context does not want it. */
    public function hasInstitutionStatistics(): bool
    {
        return Site::current()->enable_institution_usage_stats && $this->enable_institution_usage_stats !== false;
    }

    // Subscriptions and payments

    /** @return HasMany<Institution, $this> */
    public function institutions(): HasMany
    {
        return $this->hasMany(Institution::class, 'context_id');
    }

    // Languages

    /** @return list<string> languages of the website */
    public function locales(): array
    {
        return $this->withPrimaryLocale($this->supported_locales);
    }

    protected function mainLocale(): string
    {
        return $this->primary_locale;
    }

    /** @return list<string> languages in which context content and settings are entered */
    public function formLocales(): array
    {
        return $this->withPrimaryLocale($this->supported_form_locales);
    }

    /** @return list<string> languages a submission can be written in */
    public function submissionLocales(): array
    {
        return array_values(array_unique([$this->defaultSubmissionLocale(), ...$this->supported_submission_locales]));
    }

    /** @return list<string> languages in which metadata of a submission can be entered */
    public function submissionMetadataLocales(): array
    {
        return array_values(array_unique([$this->defaultSubmissionLocale(), ...$this->supported_submission_metadata_locales]));
    }

    public function defaultSubmissionLocale(): string
    {
        return $this->supported_default_submission_locale ?? $this->primary_locale;
    }

    /** @return list<string> */
    private function withPrimaryLocale(array $locales): array
    {
        return array_values(array_unique([$this->primary_locale, ...$locales]));
    }
}
