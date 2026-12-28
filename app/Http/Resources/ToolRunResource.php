<?php

namespace App\Http\Resources;

use App\Enums\ToolRunStatus;
use App\ImportExport\Progress;
use App\Models\ToolRun;
use Illuminate\Http\Request;

/** @mixin ToolRun */
final class ToolRunResource extends Resource
{
    protected array $abilities = ['delete'];

    public function toArray(Request $request): array
    {
        $isFinished = $this->status->isFinished();

        return [
            'id' => $this->id,
            'tool' => $this->tool,
            'operation' => $this->operation,
            'status' => self::enum($this->status),
            // Cron takes up new ones every minute. Later than that, the queue is long or nobody works on it.
            'isOverdue' => $this->status === ToolRunStatus::Waiting && $this->date_created->lt(now()->subMinutes(3)),
            'progress' => $isFinished ? null : app(Progress::class)->of($this->resource),
            'sourceName' => $this->source_name,
            'result' => $this->status === ToolRunStatus::Done && $this->result_name !== null ? [
                'name' => $this->result_name,
                'url' => route('api.journals.toolRuns.file', [$this->journal, $this->resource]),
            ] : null,
            'counts' => (object) $this->outcome()->kinds(),
            'items' => $this->outcome()->items(),
            'errorCount' => $this->outcome()->counts()['error'],
            'warningCount' => $this->outcome()->counts()['warning'],
            'messages' => $this->outcome()->messages(),
            'createdAt' => $this->date_created->toIso8601String(),
            'startedAt' => $this->date_started?->toIso8601String(),
            'finishedAt' => $this->date_finished?->toIso8601String(),
            ...$this->can(),
        ];
    }
}
