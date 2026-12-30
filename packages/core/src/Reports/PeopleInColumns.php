<?php

namespace Pkp\Core\Reports;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Support\Html;

/**
 * For reports with a line for every submission: its authors, its editors and what they decided side by side, with empty cells for
 * those that a submission does not have. The names of the columns come first, so how many there are at most has to be known before
 * the first submission is read.
 */
final readonly class PeopleInColumns
{
    /** What authors() and editors() read of a submission. */
    public const array RELATIONS = [
        'currentPublication.contributors.affiliations.organization',
        'stageAssignments' => ['user', 'userGroup'],
        'decisions.editor',
    ];

    /** The columns of one author. The report puts the number behind them. */
    public const array AUTHOR = [
        'user.givenName', 'user.familyName', 'user.orcid', 'common.country', 'user.affiliation', 'user.email', 'user.url', 'user.biography',
    ];

    /** The columns of one editor. Those of the decisions follow, two for each. */
    public const array EDITOR = ['user.givenName', 'user.familyName', 'user.orcid', 'user.email'];

    private const array EDITORS = [Role::Manager, Role::SectionEditor];

    /** @param int $decisions of one editor about one submission */
    private function __construct(public int $authors, public int $editors, public int $decisions) {}

    /** @param Builder<Submission> $submissions */
    public static function of(Builder $submissions): self
    {
        $ids = $submissions->clone()->select('submissions.submission_id');
        $decisions = Decision::query()->whereIn('submission_id', $ids)->whereNotNull('editor_id')->toBase();
        $people = StageAssignment::query()->whereIn('submission_id', $ids)
            ->whereIn('user_group_id', UserGroup::query()->whereIn('role_id', self::EDITORS)->select('user_group_id'))
            ->select('submission_id', 'user_id')->toBase()
            ->union($decisions->clone()->select('submission_id', 'editor_id'));

        return new self(
            self::highest(Contributor::query()->whereIn('publication_id', $submissions->clone()->select('current_publication_id'))->toBase(), 'publication_id'),
            self::highest(DB::query()->fromSub($people, 'people'), 'submission_id'),
            self::highest($decisions, 'submission_id', 'editor_id'),
        );
    }

    /** @return list<mixed> all empty if the reader must not know them: a manager can be an anonymous reviewer of the submission, too */
    public function authors(Submission $submission, User $reader): array
    {
        $isVisible = $submission->currentPublication !== null && $reader->accessTo($submission)->has(SubmissionPermission::ViewAuthorIdentity);

        return self::cells($isVisible ? $submission->currentPublication->contributors->map(self::author(...))->all() : [], $this->authors, count(self::AUTHOR));
    }

    /** @return list<mixed> those who are assigned, then others who decided something */
    public function editors(Submission $submission): array
    {
        $decisions = $submission->decisions->sortBy([['date_decided', 'asc'], ['edit_decision_id', 'asc']]);
        $byEditor = $decisions->groupBy('editor_id');

        $editors = $submission->stageAssignments
            ->filter(fn (StageAssignment $assignment) => in_array($assignment->userGroup->role_id, self::EDITORS, true))
            ->sortBy('stage_assignment_id')->pluck('user')
            ->concat($decisions->pluck('editor'))
            ->filter()->unique('user_id')->values()
            ->map(fn (User $editor) => [
                $editor->given_name->best(),
                $editor->family_name->best(),
                $editor->orcid,
                $editor->email,
                ...self::cells(
                    collect($byEditor->get($editor->id))->map(fn (Decision $decision) => [$decision->rules()->label($submission), $decision->date_decided])->all(),
                    $this->decisions,
                    2,
                ),
            ]);

        return self::cells($editors->all(), $this->editors, count(self::EDITOR) + 2 * $this->decisions);
    }

    /** @return list<mixed> */
    private static function author(Contributor $author): array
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
     * @param  array<int, list<mixed>>  $groups
     * @return list<mixed>
     */
    private static function cells(array $groups, int $number, int $size): array
    {
        return array_pad(array_merge(...$groups), $number * $size, null);
    }

    private static function highest(QueryBuilder $rows, string ...$group): int
    {
        return (int) DB::query()->fromSub($rows->selectRaw('count(*) as number')->groupBy(...$group), 'counts')->max('number');
    }
}
