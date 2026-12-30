<?php

namespace MonographReport;

use App\Models\IdentificationCode;
use App\Onix\CodeList;
use App\Onix\CodeLists;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Extensions\Contracts\Report;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Queries\EditorialSubmissions;
use Pkp\Core\Reports\DateRange;
use Pkp\Core\Reports\PeopleInColumns;
use Pkp\Core\Reports\ReportRequest;
use Pkp\Core\Support\Html;
use Pkp\Core\Support\Localized;

/** A line for every book, with its authors, its editors and what they decided side by side. */
final readonly class MonographReport implements Report
{
    private const array LOADED = [
        'currentPublication' => ['section', 'doi', 'termRows', 'categories', 'publicationFormats.identificationCodes'],
        ...PeopleInColumns::RELATIONS,
    ];

    private const array BOOK = [
        'common.id', 'common.title', 'common.abstract', 'series.series', 'submission.submit.seriesPosition', 'common.language', 'submission.coverage',
        'submission.rights', 'submission.source', 'common.subjects', 'common.type', 'search.discipline', 'common.keywords',
        'submission.supportingAgencies', 'common.status', 'common.url', 'catalog.manage.series.onlineIssn', 'catalog.manage.series.printIssn',
        'metadata.property.displayName.doi', 'catalog.categories', 'submission.identifiers', 'common.dateSubmitted', 'submission.lastModified',
        'submission.firstPublished',
    ];

    private const array DECISION = ['manager.setup.editorDecision', 'common.dateDecided'];

    public function __construct(private CodeLists $codes) {}

    public function name(): string
    {
        return 'books';
    }

    public function title(): string
    {
        return __('plugins.reports.monographReport.displayName');
    }

    public function description(): string
    {
        return __('plugins.reports.monographReport.description');
    }

    public function permission(): ContextPermission
    {
        return ContextPermission::ViewStatistics;
    }

    public function options(Press $press, User $user): array
    {
        return DateRange::options();
    }

    /** Managers get all books, series editors those they are assigned to. */
    public function rows(ReportRequest $request): Generator
    {
        $editorial = new EditorialSubmissions($request->user, $request->context);
        $books = DateRange::limit($editorial->of(null), 'date_submitted', $request);
        $people = PeopleInColumns::of($books);

        yield $this->header($people);

        $books->with(self::LOADED)
            ->withMin(['publications as first_published' => fn (Builder $versions) => $versions->where('status', PublicationStatus::Published)], 'date_published');

        foreach ($editorial->lazily($books) as $book) {
            yield $this->row($book, $request, $people);
        }
    }

    /** @return list<string> */
    private function header(PeopleInColumns $people): array
    {
        $header = array_map(__(...), self::BOOK);

        for ($n = 1; $n <= $people->authors; $n++) {
            array_push($header, ...array_map(fn (string $name) => __($name).' ('.__('user.role.author')." $n)", PeopleInColumns::AUTHOR));
        }

        for ($n = 1; $n <= $people->editors; $n++) {
            array_push($header, ...array_map(fn (string $name) => __($name).' ('.__('user.role.editor')." $n)", PeopleInColumns::EDITOR));

            for ($d = 1; $d <= $people->decisions; $d++) {
                array_push($header, ...array_map(fn (string $name) => __($name)." $d (".__('user.role.editor')." $n)", self::DECISION));
            }
        }

        return $header;
    }

    /** @return list<mixed> */
    private function row(Submission $book, ReportRequest $request, PeopleInColumns $people): array
    {
        $publication = $book->currentPublication;
        $terms = fn (?Localized $terms) => implode(', ', $terms?->best() ?? []);

        return [
            $book->id,
            Html::text($publication?->fullTitle()),
            Html::text($publication?->abstract->best()),
            $publication?->section?->name()->best(),
            $publication?->series_position,
            $book->locale,
            $publication?->coverage->best(),
            $publication?->rights->best(),
            $publication?->source->best(),
            $terms($publication?->subjects),
            $publication?->type->best(),
            $terms($publication?->disciplines),
            $terms($publication?->keywords),
            $terms($publication?->supporting_agencies),
            $this->status($book),
            url("{$request->context->path}/dashboard/editorial")."?workflowSubmissionId=$book->id",
            $publication?->section?->online_issn,
            $publication?->section?->print_issn,
            $publication?->doi?->doi,
            $publication?->categories->map(fn (Category $category) => (string) $category->title)->implode("\n"),
            $this->identifiers($publication),
            $book->date_submitted,
            $book->last_modified,
            Str::substr((string) $book->getAttribute('first_published'), 0, 10),
            ...$people->authors($book, $request->user),
            ...$people->editors($book),
        ];
    }

    /** The codes of all formats, one in a line: "ISBN-13 (15): 9789519854885". */
    private function identifiers(?Publication $publication): string
    {
        return collect($publication?->publicationFormats)->flatMap->identificationCodes
            ->filter(fn (IdentificationCode $code) => filled($code->value))
            ->map(fn (IdentificationCode $code) => $this->codes->name(CodeList::IdentificationCodeTypes, $code->code)." ($code->code): $code->value")
            ->implode("\n");
    }

    private function status(Submission $book): string
    {
        return match ($book->status) {
            SubmissionStatus::Published => __('submission.status.published'),
            SubmissionStatus::Declined => __('submission.status.declined'),
            SubmissionStatus::Scheduled => __('submission.status.scheduled'),
            SubmissionStatus::Queued => $book->stage_id->label(),
        };
    }
}
