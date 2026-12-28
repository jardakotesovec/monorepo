<?php

namespace ArticlesReport;

use App\Enums\Role;
use App\Models\Contributor;
use App\Models\Decision;
use App\Models\StageAssignment;
use App\Models\Submission;
use App\Models\UserGroup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

/** How many authors, editors and decisions of one editor a submission has at most. The names of the columns come first, so this has to be known before the first submission is read. */
final readonly class Width
{
    private function __construct(public int $authors, public int $editors, public int $decisions) {}

    /**
     * @param  Builder<Submission>  $submissions
     * @param  list<Role>  $editors
     */
    public static function of(Builder $submissions, array $editors): self
    {
        $ids = $submissions->clone()->select('submissions.submission_id');
        $decisions = Decision::query()->whereIn('submission_id', $ids)->whereNotNull('editor_id')->toBase();
        $people = StageAssignment::query()->whereIn('submission_id', $ids)
            ->whereIn('user_group_id', UserGroup::query()->whereIn('role_id', $editors)->select('user_group_id'))
            ->select('submission_id', 'user_id')->toBase()
            ->union($decisions->clone()->select('submission_id', 'editor_id'));

        return new self(
            self::highest(Contributor::query()->whereIn('publication_id', $submissions->clone()->select('current_publication_id'))->toBase(), 'publication_id'),
            self::highest(DB::query()->fromSub($people, 'people'), 'submission_id'),
            self::highest($decisions, 'submission_id', 'editor_id'),
        );
    }

    private static function highest(QueryBuilder $rows, string ...$group): int
    {
        return (int) DB::query()->fromSub($rows->selectRaw('count(*) as number')->groupBy(...$group), 'counts')->max('number');
    }
}
