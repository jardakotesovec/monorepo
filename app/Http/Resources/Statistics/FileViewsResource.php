<?php

namespace App\Http\Resources\Statistics;

use App\Enums\UsageType;
use App\Http\Resources\Resource;
use App\Models\SubmissionMetric;
use Illuminate\Http\Request;

/** @mixin SubmissionMetric */
final class FileViewsResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'submissionFileId' => $this->submission_file_id,
            'name' => $this->file->name->all(),
            'isPrimary' => self::isPrimary($this->resource),
            'submissionId' => $this->submission_id,
            'title' => $this->submission->currentPublication->title->all(),
            'views' => (int) $this->getAttribute('total'),
        ];
    }

    /** The article itself, not something that comes with it. */
    public static function isPrimary(SubmissionMetric $row): bool
    {
        return $row->getAttribute('assoc_type') === UsageType::Galley;
    }
}
