<?php

namespace Pkp\Core\ImportExport;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Queries\SubmissionFilters;
use Pkp\Core\Search\SubmissionFinder;
use Pkp\Core\Support\Html;

final readonly class SubmissionChoices implements Choices
{
    public function __construct(private SubmissionFinder $submissions) {}

    public function page(Selection $selection, Context $context, User $user, ?string $search, array $filters, int $perPage): LengthAwarePaginator
    {
        /** @var Builder<Submission> $query */
        $query = $selection->of($context);
        SubmissionFilters::apply($query, $filters);
        $query->when($filters['stages'] ?? [], fn (Builder $query, array $stages) => $query->whereIn('stage_id', $stages))->with('currentPublication');

        return $this->submissions->matching($query, $context, $user, $search)->paginate($perPage)->through($this->describe(...));
    }

    public function filters(Selection $selection, Context $context): array
    {
        $sections = $context->sections()->orderBy('seq')->get();

        return [
            // What is published has left the stages behind.
            ...$selection === CommonSelection::Submissions ? [$this->stages()] : [],
            ...$sections->isEmpty() ? [] : [new ChoiceFilter('sectionIds', __('section.section'), __('editor.allSections'), $sections
                ->map(fn (Section $section) => ['value' => $section->id, 'label' => (string) $section->name()])->all())],
            new ChoiceFilter('daysInactive', __('submission.list.daysSinceLastActivity'), __('common.all'),
                array_map(fn (int $days) => ['value' => $days, 'label' => "≥ $days"], [30, 60, 90, 180]), isList: false),
        ];
    }

    private function stages(): ChoiceFilter
    {
        return new ChoiceFilter('stages', __('workflow.stage'), __('common.all'), array_map(fn (WorkflowStage $stage) => [
            'value' => Str::camel($stage->name),
            'label' => $stage === WorkflowStage::Done ? __('submission.status.published') : $stage->label(),
        ], [...WorkflowStage::configurable(), WorkflowStage::Done]));
    }

    /** @return array{id: int, title: string, note: string|null} */
    private function describe(Submission $submission): array
    {
        return [
            'id' => $submission->id,
            'title' => Html::text($submission->currentPublication?->fullTitle()) ?: (string) $submission->id,
            'note' => null,
        ];
    }
}
