<?php

namespace Pkp\Core\Http\Requests;

use Pkp\Core\Enums\WorkflowStage;

final class ListTasksRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['stage' => [$this->enumRule(WorkflowStage::configurable())]];
    }

    public function stage(): ?WorkflowStage
    {
        return $this->enumCase(WorkflowStage::class, $this->validated('stage'));
    }
}
