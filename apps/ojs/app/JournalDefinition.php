<?php

namespace App;

use App\Enums\IssueAssignment;
use App\Enums\PaymentType;
use App\Enums\PublicationAccess;
use App\Enums\UsageType;
use App\Mail\News;
use App\Mail\Subscriptions;
use App\Models\Issue;
use App\Models\IssueGalley;
use App\Models\Subscription;
use App\Models\SubscriptionType;
use App\Oai\DriverSet;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Application\ContextTable;
use Pkp\Core\Application\SectionTable;
use Pkp\Core\Decisions\Decisions;
use Pkp\Core\Enums\CategoryOrder;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\SubmissionMetric;
use Pkp\Core\Models\Tombstone;
use Pkp\Core\Models\User;
use Pkp\Core\Review\CitableReviews;
use Pkp\Core\Rules\DoiSuffixPattern;
use Pkp\Galleys\Galley;

/** What a journal system is: issues, galleys, subscriptions and fees. */
final class JournalDefinition extends ApplicationDefinition
{
    public function name(): string
    {
        return 'Open Journal Systems';
    }

    public function product(): string
    {
        return 'ojs2';
    }

    public function homepage(): string
    {
        return 'https://pkp.sfu.ca/ojs/';
    }

    public function context(): ContextTable
    {
        return new ContextTable('journals', 'journal_id', assocType: 0x100, query: 'journal', thumbnail: 'journalThumbnail', works: 'articles');
    }

    public function section(): SectionTable
    {
        return new SectionTable('sections', 'section_id', contextKey: 'journal_id');
    }

    public function representation(): string
    {
        return Galley::class;
    }

    public function workPath(): string
    {
        return 'article/view';
    }

    public function stages(): array
    {
        return [WorkflowStage::Submission, WorkflowStage::Review, WorkflowStage::Copyediting, WorkflowStage::Production];
    }

    public function decisions(): Decisions
    {
        return Decisions::withOneReview();
    }

    public function models(): array
    {
        return [
            0x103 => Issue::class,
            0x105 => IssueGalley::class,
        ];
    }

    public function relations(): array
    {
        return [
            Journal::class => [
                'issues' => Issue::of(...),
                'currentIssue' => Issue::currentOf(...),
                'customIssueOrder' => Issue::customOrderOf(...),
                'subscriptionTypes' => SubscriptionType::of(...),
                'subscriptions' => Subscription::of(...),
                'completedPayments' => CompletedPayment::of(...),
                'openPayments' => OpenPayment::of(...),
            ],
            Publication::class => [
                'issue' => Issue::ofPublication(...),
                'galleys' => Galley::of(...),
            ],
            Submission::class => [
                'metrics' => SubmissionMetric::of(...),
                'completedPayments' => fn (Submission $submission) => $submission->hasMany(CompletedPayment::class, 'assoc_id')->whereIn('payment_type', PaymentType::forItem(Submission::class)),
                'citableReviews' => CitableReviews::of(...),
            ],
            SubmissionFile::class => ['galleys' => Galley::ofFile(...)],
            Doi::class => [
                'galleys' => Galley::ofDoi(...),
                'issue' => Issue::ofDoi(...),
            ],
            User::class => [
                'subscriptions' => Subscription::ofUser(...),
                'completedPayments' => CompletedPayment::ofUser(...),
            ],
        ];
    }

    public function fields(): array
    {
        return [
            Journal::class => $this->fieldsOfJournals(),
            Publication::class => [
                Field::enum('issue_assignment', IssueAssignment::class)->readOnly()->description('What the editor chose. Read it with IssueAssignment::of().'),
            ],
            Category::class => [
                Field::enum('sort_option', CategoryOrder::class)->default(CategoryOrder::PublicationDateDesc)->description('Order of the articles on the page of the category.'),
            ],
            Section::class => [
                Field::string('abbreviation')->storedAs('abbrev')->localized()->rules('required', 'max:80'),
            ],
            Galley::class => [
                Field::string('generated_from')->readOnly()->description('"editor" if the galley was made from the body text.'),
            ],
            Tombstone::class => [
                Field::boolean(DriverSet::SET)->description('Everybody could read the article.'),
            ],
        ];
    }

    public function casts(): array
    {
        return [
            Publication::class => ['access_status' => PublicationAccess::class, 'seq' => 'float'],
            Section::class => [
                'meta_indexed' => 'boolean',
                'meta_reviewed' => 'boolean',
                'abstracts_not_required' => 'boolean',
                'hide_title' => 'boolean',
                'hide_author' => 'boolean',
                'abstract_word_count' => 'integer',
            ],
            SubmissionMetric::class => ['assoc_type' => UsageType::class],
            OpenPayment::class => ['payment_type' => PaymentType::class],
            CompletedPayment::class => ['payment_type' => PaymentType::class],
        ];
    }

    public function mailables(): array
    {
        return [
            News\IssueOpenToRead::class,
            News\IssuePublished::class,
            Subscriptions\IndividualSubscriptionPurchased::class,
            Subscriptions\IndividualSubscriptionRenewed::class,
            Subscriptions\InstitutionalSubscriptionPurchased::class,
            Subscriptions\InstitutionalSubscriptionRenewed::class,
            Subscriptions\PaymentRequested::class,
            Subscriptions\SubscriptionCreated::class,
            Subscriptions\SubscriptionExpired::class,
            Subscriptions\SubscriptionExpiredLastNotice::class,
            Subscriptions\SubscriptionExpiresSoon::class,
        ];
    }

    /** @return list<Field> */
    private function fieldsOfJournals(): array
    {
        return [
            // Copyright and identifiers
            Field::string('copyright_year_basis')->rules('in:issue,submission')->default('issue'),
            Field::list('enabled_doi_types', ['in:publication,representation,issue,peerReview'])->default(['publication']),
            Field::string('doi_publication_suffix_pattern')->rules('max:255', new DoiSuffixPattern('jxviYapg')),
            Field::string('doi_representation_suffix_pattern')->rules('max:255', new DoiSuffixPattern('jxviYapg')),
            Field::string('doi_issue_suffix_pattern')->rules('max:255', new DoiSuffixPattern('jxviYapg')),
            Field::list('enable_publisher_id', ['in:publication,galley,issue,issueGalley'])->default([]),

            // Open access, at once or later
            Field::enum('publishing_mode', PublishingMode::class)->default(PublishingMode::OpenAccess),
            Field::integer('delayed_open_access_duration'),
            Field::boolean('enable_open_access_notification')->default(false),

            Field::string('publisher_url')->rules('url:http,https'),
            Field::boolean('enable_article_number')->default(false),

            // Networks that keep copies
            Field::boolean('enable_lockss')->default(false),
            Field::string('lockss_license')->localized(),
            Field::boolean('enable_clockss')->default(false),
            Field::string('clockss_license')->localized(),

            // Payments
            Field::boolean('payments_enabled')->default(false),
            Field::string('payment_plugin_name')->description('Name of the payment method.'),
            Field::string('manual_payment_instructions')->description('What somebody has to do who pays by bank transfer or in another way outside of the application.'),
            Field::number('publication_fee')->default(0),
            Field::number('purchase_article_fee')->default(0),
            Field::number('purchase_issue_fee'),
            Field::boolean('restrict_work_access')->storedAs('restrictArticleAccess')->default(false),
            Field::boolean('restrict_only_pdf')->default(false),

            // Subscriptions
            Field::string('subscription_name'),
            Field::string('subscription_email')->rules('email'),
            Field::string('subscription_phone'),
            Field::string('subscription_mailing_address'),
            Field::html('subscription_additional_information')->trusted()->localized(),
            Field::boolean('subscription_expiry_partial')->default(false),
            Field::boolean('enable_subscription_online_payment_notification_purchase_individual')->default(false),
            Field::boolean('enable_subscription_online_payment_notification_purchase_institutional')->default(false),
            Field::boolean('enable_subscription_online_payment_notification_renew_individual')->default(false),
            Field::boolean('enable_subscription_online_payment_notification_renew_institutional')->default(false),
            Field::integer('num_months_before_subscription_expiry_reminder'),
            Field::integer('num_weeks_before_subscription_expiry_reminder'),
            Field::integer('num_months_after_subscription_expiry_reminder'),
            Field::integer('num_weeks_after_subscription_expiry_reminder'),
        ];
    }
}
