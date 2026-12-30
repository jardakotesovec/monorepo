<?php

namespace Funding\Http;

use Pkp\Core\Http\Requests\ListRequest;

final class ListGrantsRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'submissionIds' => ['array', 'list', 'max:100'],
            'submissionIds.*' => ['integer', 'max:2147483647'],
        ];
    }
}
