<?php

namespace ArticlesReport;

use App\Access\JournalPermission;
use App\Access\SubmissionPermission;
use App\Enums\ContributorType;
use App\Enums\PublicationStatus;
use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Enums\WorkflowStage;
use App\Extensions\Contracts\Report;
use App\Models\Contributor;
use App\Models\Decision;
use App\Models\Journal;
use App\Models\StageAssignment;
use App\Models\Submission;
use App\Models\User;
use App\Queries\EditorialSubmissions;
use App\Reports\DateRange;
use App\Reports\ReportRequest;
use App\Support\Html;
use App\Support\Localized;
use Generator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/** A line for every submission, with its authors, its editors and what they decided side by side. */
final readonly class ArticlesReport implements Report
{
    private const array EDITORS = [Role::Manager, Role::SectionEditor];

    private const array LOADED = [
        'currentPublication' => ['section', 'doi', 'termRows', 'contributors.affiliations.organization'],
        'stageAssignments' => ['user', 'userGroup'],
        'decisions.editor',
    ];

    public function name(): string
    {
        return 'articles';
    }

    public function title(): string
    {
        return __('plugins.reports.articles.displayName');
    }

    public function description(): string
    {
        return __('plugins.reports.articles.description');
    }

    public function permission(): JournalPermission
    {
        return JournalPermission::ViewStatistics;
    }

    public function options(Journal $journal, User $user): array
    {
        return DateRange::options();
    }

    /** Managers get all submissions, section editors those they are assigned to. */
    public function rows(ReportRequest $request): Generator
    {
        $editorial = new EditorialSubmissions($request->user, $request->journal);
        $submissions = DateRange::limit($editorial->of(null), 'date_submitted', $request);
        $width = Width::of($submissions, self::EDITORS);

        yield $this->header($width);

        $submissions->with(self::LOADED)
            ->withMin(['publications as first_published' => fn (Builder $versions) => $versions->where('status', PublicationStatus::Published)], 'date_published');

        foreach ($editorial->lazily($submissions) as $submission) {
            yield $this->row($submission, $request, $width);
        }
    }

    /** @return list<string> */
    private function header(Width $width): array
    {
        $names = ['article.submissionId', 'article.title', 'article.abstract'];
        $author = ['user.givenName', 'user.familyName', 'user.orcid', 'common.country', 'user.affiliation', 'user.email', 'user.url', 'user.biography'];
        $article = [
            'section.title', 'common.language', 'article.coverage', 'submission.rights', 'submission.source', 'common.subjects', 'common.type',
            'search.discipline', 'common.keywords', 'submission.supportingAgencies', 'common.status', 'common.url', 'metadata.property.displayName.doi',
            'common.dateSubmitted', 'submission.lastModified', 'submission.firstPublished',
        ];
        $editor = ['user.givenName', 'user.familyName', 'user.orcid', 'user.email'];
        $numbered = fn (array $names, string $role, int $number) => array_map(fn (string $name) => __($name).' ('.__($role)." $number)", $names);
        $header = array_map(__(...), $names);

        for ($n = 1; $n <= $width->authors; $n++) {
            array_push($header, ...$numbered($author, 'user.role.author', $n));
        }

        array_push($header, ...array_map(__(...), $article));

        for ($n = 1; $n <= $width->editors; $n++) {
            array_push($header, ...$numbered($editor, 'user.role.editor', $n));

            for ($d = 1; $d <= $width->decisions; $d++) {
                foreach (['submission.editorDecision', 'common.dateDecided'] as $name) {
                    // Two spaces, as ever: programs look for the names.
                    $header[] = __($name)." $d  (".__('user.role.editor')." $n)";
                }
            }
        }

        return $header;
    }

    /** @return list<mixed> */
    private function row(Submission $submission, ReportRequest $request, Width $width): array
    {
        $publication = $submission->currentPublication;
        // A manager can be an anonymous reviewer of the submission, too.
        $showsAuthors = $request->user->accessTo($submission)->has(SubmissionPermission::ViewAuthorIdentity);
        $terms = fn (?Localized $terms) => implode(', ', $terms?->best() ?? []);

        return [
            $submission->id,
            Html::text($publication?->fullTitle()),
            Html::text($publication?->abstract->best()),
            ...$this->cells($showsAuthors && $publication !== null ? $publication->contributors->map($this->author(...))->all() : [], $width->authors, 8),
            $publication?->section?->title->best(),
            $submission->locale,
            $publication?->coverage->best(),
            $publication?->rights->best(),
            $publication?->source->best(),
            $terms($publication?->subjects),
            $publication?->type->best(),
            $terms($publication?->disciplines),
            $terms($publication?->keywords),
            $terms($publication?->supporting_agencies),
            $this->status($submission),
            url("{$request->journal->path}/dashboard/editorial")."?workflowSubmissionId=$submission->id",
            $publication?->doi?->doi,
            $submission->date_submitted,
            $submission->last_modified,
            Str::substr((string) $submission->getAttribute('first_published'), 0, 10),
            ...$this->cells($this->editors($submission, $width), $width->editors, 4 + 2 * $width->decisions),
        ];
    }

    /** @return list<mixed> */
    private function author(Contributor $author): array
    {
        $isPerson = $author->contributor_type === ContributorType::Person;

        return [
            $isPerson ? $author->given_name->best() : $author->name(),
            $isPerson ? $author->family_name->best() : null,
            $author->orcid,
            $author->country,
            $author->affiliations->map->displayName()->implode('; '),
            $author->email,
            $author->url,
            Html::text($author->biography->best()),
        ];
    }

    /**
     * Those who are assigned, then others who decided something.
     *
     * @return list<list<mixed>>
     */
    private function editors(Submission $submission, Width $width): array
    {
        $decisions = $submission->decisions->sortBy('edit_decision_id')->groupBy('editor_id');

        return $submission->stageAssignments
            ->filter(fn (StageAssignment $assignment) => in_array($assignment->userGroup->role_id, self::EDITORS, true))
            ->sortBy('stage_assignment_id')->pluck('user')
            ->concat($submission->decisions->sortBy('edit_decision_id')->pluck('editor'))
            ->filter()->unique('user_id')->values()
            ->map(fn (User $editor) => [
                $editor->given_name->best(),
                $editor->family_name->best(),
                $editor->orcid,
                $editor->email,
                ...$this->cells(
                    collect($decisions->get($editor->id))->map(fn (Decision $decision) => [$decision->decision->rules()->label($submission), $decision->date_decided])->all(),
                    $width->decisions,
                    2,
                ),
            ])
            ->all();
    }

    /**
     * Side by side, with empty cells for those that this submission does not have.
     *
     * @param  array<int, list<mixed>>  $groups
     * @return list<mixed>
     */
    private function cells(array $groups, int $number, int $size): array
    {
        return array_pad(array_merge(...$groups), $number * $size, null);
    }

    private function status(Submission $submission): string
    {
        return __(match ($submission->status) {
            SubmissionStatus::Published => 'submission.status.published',
            SubmissionStatus::Declined => 'submission.status.declined',
            SubmissionStatus::Scheduled => 'submission.status.scheduled',
            SubmissionStatus::Queued => match ($submission->stage_id->configured()) {
                WorkflowStage::Submission => 'submission.submission',
                WorkflowStage::Review => 'submission.review',
                WorkflowStage::Copyediting => 'submission.copyediting',
                default => 'submission.production',
            },
        });
    }
}
