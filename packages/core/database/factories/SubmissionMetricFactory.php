<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\UsageFileType;
use Pkp\Core\Enums\WorkView;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionMetric;

/** @extends Factory<SubmissionMetric> */
final class SubmissionMetricFactory extends Factory
{
    protected $model = SubmissionMetric::class;

    public function definition(): array
    {
        return [
            'load_id' => 'usage_events_20260101.log',
            'submission_id' => Submission::factory(),
            'context_id' => fn (array $attributes) => Submission::findOrFail($attributes['submission_id'])->context_id,
            'assoc_type' => WorkView::Page->value,
            'date' => '2026-01-01',
            'metric' => 1,
        ];
    }

    public function ofFile(UsageFileType $fileType = UsageFileType::Pdf): self
    {
        return $this->state(['assoc_type' => WorkView::File->value, 'file_type' => $fileType]);
    }
}
