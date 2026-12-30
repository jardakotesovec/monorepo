<?php

namespace Pkp\Core\Http\Resources\Statistics;

use Illuminate\Http\Request;
use Pkp\Core\Enums\WorkView;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\SubmissionMetric;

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

    /** The work itself, not something that comes with it. */
    public static function isPrimary(SubmissionMetric $row): bool
    {
        return (int) $row->getRawOriginal('assoc_type') === WorkView::File->value;
    }
}
