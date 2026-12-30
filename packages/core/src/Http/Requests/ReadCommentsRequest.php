<?php

namespace Pkp\Core\Http\Requests;

final class ReadCommentsRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'submissionId' => ['required_without:publicationIds', 'integer'],
            'publicationIds' => ['required_without:submissionId', 'array', 'max:100'],
            'publicationIds.*' => ['integer'],
        ];
    }
}
