<?php

namespace App\Http\Requests;

use Pkp\Core\Http\Requests\ApiRequest;

final class PublishIssueRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'makeCurrent' => ['boolean'],
            'notifyReaders' => ['boolean'],
        ];
    }
}
