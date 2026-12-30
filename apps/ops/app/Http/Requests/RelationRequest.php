<?php

namespace App\Http\Requests;

use App\Enums\RelationStatus;
use Pkp\Core\Http\Requests\ApiRequest;

/** Whether a preprint has appeared in a journal, and where. */
final class RelationRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'relationStatus' => ['required', $this->enumRule(RelationStatus::class)],
            // A form also sends what it does not show at the moment.
            'vorDoi' => ['exclude_unless:relationStatus,published', 'nullable', 'url:http,https', 'max:255'],
        ];
    }

    public function status(): RelationStatus
    {
        return $this->enumCase(RelationStatus::class, $this->validated('relationStatus'));
    }
}
