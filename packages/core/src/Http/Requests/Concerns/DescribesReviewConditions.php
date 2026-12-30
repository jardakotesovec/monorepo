<?php

namespace Pkp\Core\Http\Requests\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Models\ReviewForm;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Support\CurrentContext;

/** For requests that say until when and how somebody reviews. */
trait DescribesReviewConditions
{
    /** @return array<string, mixed> by attribute name of ReviewAssignment, only what was sent */
    public function conditions(): array
    {
        $values = [
            'responseDueDate' => ['date_response_due', fn (string $date) => CarbonImmutable::parse($date)],
            'dueDate' => ['date_due', fn (string $date) => CarbonImmutable::parse($date)],
            'reviewMethod' => ['review_method', fn (string $name) => $this->enumCase(ReviewMethod::class, $name)],
            'isReviewPubliclyVisible' => ['is_review_publicly_visible', fn () => $this->boolean('isReviewPubliclyVisible')],
            'reviewFormId' => ['review_form_id', fn (int|string|null $id) => $id === null ? null : (int) $id],
        ];

        return collect($this->validated())
            ->intersectByKeys($values)
            ->mapWithKeys(fn (mixed $value, string $name) => [$values[$name][0] => $values[$name][1]($value)])
            ->all();
    }

    /** @return list<int>|null null if they were not sent */
    public function fileIds(): ?array
    {
        return $this->has('fileIds') ? array_map(intval(...), $this->validated('fileIds')) : null;
    }

    /** @return array<string, list<mixed>> */
    protected function dateRules(string $presence = 'sometimes'): array
    {
        return [
            'responseDueDate' => [$presence, 'date_format:Y-m-d'],
            'dueDate' => [$presence, 'date_format:Y-m-d'],
        ];
    }

    /** @return array<string, list<mixed>> */
    protected function conditionRules(?ReviewRound $round, ?int $presentFormId = null): array
    {
        return [
            ...$this->dateRules(),
            'reviewMethod' => [$this->enumRule(ReviewMethod::class)],
            'isReviewPubliclyVisible' => ['boolean'],
            'reviewFormId' => ['nullable', 'integer', Rule::exists(ReviewForm::class, 'review_form_id')
                ->where('assoc_id', app(CurrentContext::class)->id())
                ->where(fn (Builder $query) => $query->where('is_active', 1)->orWhere('review_form_id', $presentFormId))],
            'fileIds' => ['array', 'list'],
            'fileIds.*' => ['integer', 'distinct', Rule::exists('review_round_files', 'submission_file_id')
                ->where('review_round_id', $round?->id)
                // Revisions and what other reviewers attached belong to the round too.
                ->where(fn (Builder $query) => $query->whereIn('submission_file_id', SubmissionFile::query()->whereIn('file_stage', [FileStage::ReviewFile, FileStage::InternalReviewFile])->select('submission_file_id')))],
        ];
    }

    /** @param array<string, mixed> $present attributes that stay unless something else was sent */
    protected function requireDatesInOrder(Validator $validator, array $present): void
    {
        if ($validator->errors()->hasAny(['responseDueDate', 'dueDate'])) {
            return;
        }

        $dates = [...$present, ...$this->only(['responseDueDate', 'dueDate'])];

        if ($dates['responseDueDate'] && $dates['dueDate'] && CarbonImmutable::parse($dates['dueDate'])->startOfDay() < CarbonImmutable::parse($dates['responseDueDate'])->startOfDay()) {
            $validator->errors()->add('dueDate', __('editor.review.importantDates.notice'));
        }
    }
}
