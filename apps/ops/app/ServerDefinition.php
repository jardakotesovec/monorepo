<?php

namespace App;

use App\Enums\RelationStatus;
use App\Enums\UsageType;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Application\ContextTable;
use Pkp\Core\Application\SectionTable;
use Pkp\Core\Decisions\Decisions;
use Pkp\Core\Decisions\Rules;
use Pkp\Core\Enums\CategoryOrder;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Enums\WizardStep;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Server;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\SubmissionMetric;
use Pkp\Core\Rules\DoiSuffixPattern;
use Pkp\Galleys\Galley;

/** What a preprint server is: preprints with their galleys, looked at by a moderator and posted without a review. */
final class ServerDefinition extends ApplicationDefinition
{
    public function name(): string
    {
        return 'Open Preprint Systems';
    }

    public function product(): string
    {
        return 'ops';
    }

    public function homepage(): string
    {
        return 'https://pkp.sfu.ca/ops/';
    }

    public function context(): ContextTable
    {
        return new ContextTable('servers', 'server_id', assocType: 0x100, query: 'server', thumbnail: 'serverThumbnail', works: 'submissions', directory: 'contexts');
    }

    public function section(): SectionTable
    {
        return new SectionTable('sections', 'section_id', contextKey: 'server_id');
    }

    public function representation(): string
    {
        return Galley::class;
    }

    public function workPath(): string
    {
        return 'preprint/view';
    }

    public function stages(): array
    {
        return [WorkflowStage::Production];
    }

    /** The editors take only the first two. The others follow when a preprint is posted and taken offline. */
    public function decisions(): Decisions
    {
        return new Decisions([
            new Rules\InitialDecline(DecisionType::InitialDecline),
            new Rules\RevertInitialDecline(DecisionType::RevertInitialDecline),
            new Rules\ReturnToWorkflow(DecisionType::ReturnToWorkflow),
            new Rules\ReturnToDone(DecisionType::ReturnToDone),
            new Rules\MoveToDone(DecisionType::MoveToDone),
        ]);
    }

    public function relations(): array
    {
        return [
            Publication::class => ['galleys' => Galley::of(...)],
            SubmissionFile::class => ['galleys' => Galley::ofFile(...)],
            Doi::class => ['galleys' => Galley::ofDoi(...)],
        ];
    }

    public function fields(): array
    {
        return [
            Server::class => [
                Field::boolean('authors_can_post')->default(false)->description('Authors post their preprints and new versions by themselves, without a moderator.'),
                Field::list('enabled_doi_types', ['in:publication,representation'])->default(['publication']),
                Field::list('enable_publisher_id', ['in:publication,galley'])->default([]),
                // Server, identifier of the publisher, preprint and galley.
                Field::string('doi_publication_suffix_pattern')->rules('max:255', new DoiSuffixPattern('jxabgf')),
                Field::string('doi_representation_suffix_pattern')->rules('max:255', new DoiSuffixPattern('jxabgf')),
                // Nobody can subscribe to a server.
                Field::enum('publishing_mode', PublishingMode::class)->rules('in:openAccess,none')->default(PublishingMode::OpenAccess),
                Field::boolean('posted_acknowledgement')->default(true)->description('All authors get an email when a preprint or a new version is online.'),
                Field::string('sponsoring_organization')->rules('max:255'),
            ],
            Category::class => [
                Field::enum('sort_option', CategoryOrder::class)->default(CategoryOrder::PublicationDateDesc)->description('Order of the preprints on the page of the category.'),
            ],
            Section::class => [
                Field::string('abbreviation')->storedAs('abbrev')->localized()->rules('required', 'max:80'),
                Field::html('description')->localized(),
                Field::string('path')->rules('max:255')->description('The address of its page.'),
            ],
            Submission::class => [
                Field::boolean('taken_offline')->default(false)->readOnly()->description('A moderator has taken it offline. Its authors do not post it again.'),
            ],
            Publication::class => [
                Field::enum('relation_status', RelationStatus::class)->default(RelationStatus::Unknown)->description('Whether it has appeared in a journal, too.'),
                Field::string('vor_doi')->rules('url:http,https')->description('Where it has appeared: the DOI of the version of record as an address.'),
            ],
        ];
    }

    public function mailables(): array
    {
        return [
            Mail\NewVersionPosted::class,
            Mail\Posted::class,
            Mail\SubmissionAcknowledgementCanPost::class,
        ];
    }

    public function casts(): array
    {
        return [
            Section::class => [
                'meta_indexed' => 'boolean',
                'abstracts_not_required' => 'boolean',
                'hide_title' => 'boolean',
                'hide_author' => 'boolean',
                'abstract_word_count' => 'integer',
            ],
            SubmissionMetric::class => ['assoc_type' => UsageType::class],
        ];
    }

    public function versionStages(): array
    {
        return [VersionStage::AuthorOriginal];
    }

    /** Instead of the files there are the galleys, see GalleysStep. */
    public function wizardSteps(): array
    {
        return [WizardStep::Details, WizardStep::Contributors, WizardStep::Editors, WizardStep::Review];
    }
}
