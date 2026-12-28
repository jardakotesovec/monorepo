<?php

namespace App\Http\Requests;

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
