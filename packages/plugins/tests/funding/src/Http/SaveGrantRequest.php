<?php

namespace Funding\Http;

use Pkp\Core\Http\Requests\ApiRequest;

final class SaveGrantRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'funder' => [$this->isMethod('POST') ? 'required' : 'filled', 'string', 'max:255'],
            'number' => ['nullable', 'string', 'max:255'],
            'reportDueDate' => ['nullable', 'date_format:Y-m-d'],
            'reportDate' => ['nullable', 'date_format:Y-m-d'],
        ];
    }
}
