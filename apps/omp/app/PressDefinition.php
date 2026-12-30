<?php

namespace App;

use App\Decisions\PressDecisions;
use App\Enums\CatalogOrder;
use App\Enums\FormatEvent;
use App\Enums\PaymentType;
use App\Enums\UsageType;
use App\Enums\WorkType;
use App\Mail\SentToInternalReview;
use App\Models\Chapter;
use App\Models\PublicationFormat;
use App\Models\Representative;
use App\Onix\CodeList;
use App\Rules\ChapterOfSameVersion;
use App\Rules\OnixCode;
use Illuminate\Validation\Rule;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Application\ContextTable;
use Pkp\Core\Application\SectionTable;
use Pkp\Core\Decisions\Decisions;
use Pkp\Core\Enums\MetadataRequirement;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\SubmissionMetric;
use Pkp\Core\Rules\DoiSuffixPattern;
use Pkp\Core\Rules\Issn;

/** What a press is: books in series, with an internal review, chapters and publication formats. */
final class PressDefinition extends ApplicationDefinition
{
    public function name(): string
    {
        return 'Open Monograph Press';
    }

    public function product(): string
    {
        return 'omp';
    }

    public function homepage(): string
    {
        return 'https://pkp.sfu.ca/omp/';
    }

    public function context(): ContextTable
    {
        return new ContextTable('presses', 'press_id', assocType: 0x200, query: 'press', thumbnail: 'pressThumbnail', works: 'monographs');
    }

    public function section(): SectionTable
    {
        return new SectionTable('series', 'series_id', contextKey: 'press_id', isRequired: false, asksForAbstracts: false);
    }

    public function representation(): string
    {
        return PublicationFormat::class;
    }

    public function workPath(): string
    {
        return 'catalog/book';
    }

    public function stages(): array
    {
        return [
            WorkflowStage::Submission, WorkflowStage::InternalReview, WorkflowStage::Review, WorkflowStage::Copyediting, WorkflowStage::Production,
        ];
    }

    public function decisions(): Decisions
    {
        return PressDecisions::all();
    }

    public function models(): array
    {
        return [0x214 => Chapter::class];
    }

    public function relations(): array
    {
        return [
            Press::class => ['completedPayments' => CompletedPayment::of(...), 'openPayments' => OpenPayment::of(...)],
            Publication::class => [
                'chapters' => Chapter::of(...),
                'chaptersWithPage' => Chapter::withPage(...),
                'publicationFormats' => PublicationFormat::of(...),
            ],
            Series::class => ['categories' => fn (Series $series) => $series->belongsToMany(Category::class, 'series_categories', 'series_id', 'category_id')],
            Submission::class => ['representatives' => Representative::of(...)],
            SubmissionFile::class => ['doi' => fn (SubmissionFile $file) => $file->belongsTo(Doi::class, 'doi_id')],
        ];
    }

    public function fields(): array
    {
        return [
            Press::class => [
                // Who publishes, for the book trade: name, place, and a code of the kind that list 44 of ONIX says.
                Field::string('publisher')->rules('max:255'),
                Field::string('location')->rules('max:255'),
                Field::string('code_type')->rules(new OnixCode(CodeList::PublisherCodeTypes)),
                Field::string('code_value')->rules('max:255'),
                Field::list('enabled_doi_types', ['in:publication,chapter,representation,file'])->default(['publication']),
                Field::list('enable_publisher_id', ['in:publication,chapter,representation,file'])->default([]),
                // Press, identifier of the publisher, book, chapter, format and file.
                Field::string('doi_publication_suffix_pattern')->rules('max:255', new DoiSuffixPattern('pxmcfs')),
                Field::string('doi_chapter_suffix_pattern')->rules('max:255', new DoiSuffixPattern('pxmcfs')),
                Field::string('doi_representation_suffix_pattern')->rules('max:255', new DoiSuffixPattern('pxmcfs')),
                Field::string('doi_file_suffix_pattern')->rules('max:255', new DoiSuffixPattern('pxmcfs'))->storedAs('doiSubmissionFileSuffixPattern'),

                // The catalog
                Field::string('catalog_sort_option')->rules(Rule::enum(CatalogOrder::class))->default(CatalogOrder::PublicationDateDesc->value),
                Field::integer('cover_thumbnails_max_width')->rules('min:1')->default(106),
                Field::integer('cover_thumbnails_max_height')->rules('min:1')->default(100),
                Field::boolean('display_featured_books')->default(false),
                Field::boolean('display_new_releases')->default(false),
                Field::list('browse_lists', ['in:newReleases,categories,series'])->default(['newReleases', 'categories', 'series'])
                    ->description('What the block "Browse" of the sidebar has.'),

                // Submission and review
                Field::enum('thema', MetadataRequirement::class)->rules('not_in:requested')->default(MetadataRequirement::Off)
                    ->description('Subjects of the scheme Thema. Nobody can be asked for them without having to choose one.'),
                Field::html('internal_review_guidelines')->trusted()->localized(),

                // Readers. No form offers another mode, but the core asks for it.
                Field::enum('publishing_mode', PublishingMode::class)->default(PublishingMode::OpenAccess),
                Field::boolean('restrict_work_access')->storedAs('restrictMonographAccess')->default(false),
                Field::boolean('payments_enabled')->default(false),
                Field::string('payment_plugin_name')->default('ManualPayment'),
                Field::string('manual_payment_instructions')->description('What somebody has to do who pays by bank transfer or in another way outside of the application.'),
            ],
            Series::class => [
                Field::string('prefix')->localized()->rules('max:255'),
                Field::string('subtitle')->localized()->rules('max:255'),
                Field::html('description')->localized(),
                Field::string('online_issn')->rules(new Issn),
                Field::string('print_issn')->rules(new Issn),
                Field::string('sort_option')->rules(Rule::enum(CatalogOrder::class))->description('The order of its books. Without one, that of the catalog.'),
            ],
            Category::class => [
                Field::enum('sort_option', CatalogOrder::class)->default(CatalogOrder::PublicationDateDesc)->description('Order of the books on the page of the category.'),
            ],
            Submission::class => [
                Field::boolean('has_chapter_dates')->storedAs('enableChapterPublicationDates')->default(false)->readOnly()
                    ->description('Whether each chapter can have a publication date of its own. Without, they have that of the book.'),
                // For the book trade, in codes of ONIX: whom the book is for, by the lists 28, 30 and 77.
                Field::string('audience')->readOnly(),
                Field::string('audience_range_qualifier')->readOnly()->description('What the range means, e.g. school grades or age.'),
                Field::string('audience_range_from')->readOnly(),
                Field::string('audience_range_to')->readOnly(),
                Field::string('audience_range_exact')->readOnly(),
            ],
            Publication::class => [
                // For the chapters of an edited volume that have none of their own when it is published. See UpdateBookRequest.
                Field::string('chapter_license_url')->rules('url:http,https', 'max:2047')->readOnly(),
                // Those of the press on the day of publishing, see NotePublisher.
                Field::string('code_type')->rules(new OnixCode(CodeList::PublisherCodeTypes))->readOnly(),
                Field::string('code_value')->readOnly(),
            ],
            EventLogEntry::class => [Field::string('publication_format_name')->localized()->readOnly()],
            SubmissionFile::class => [
                Field::integer('chapter_id')->storedAs('chapterId')->rules(new ChapterOfSameVersion)
                    ->description('Of a file of a publication format: the chapter that it has.'),
            ],
        ];
    }

    public function casts(): array
    {
        return [
            CompletedPayment::class => ['payment_type' => PaymentType::class],
            OpenPayment::class => ['payment_type' => PaymentType::class],
            Series::class => ['featured' => 'boolean', 'image' => 'array'],
            EventLogEntry::class => ['event_type' => FormatEvent::class],
            Submission::class => ['work_type' => WorkType::class],
            SubmissionMetric::class => ['assoc_type' => UsageType::class],
        ];
    }

    public function mailables(): array
    {
        return [SentToInternalReview::class];
    }
}
