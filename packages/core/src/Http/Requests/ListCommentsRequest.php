<?php

namespace Pkp\Core\Http\Requests;

final class ListCommentsRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'isApproved' => ['boolean'],
            'isReported' => ['boolean'],
            'userIds' => ['array'],
            'userIds.*' => ['integer'],
            'publicationIds' => ['array'],
            'publicationIds.*' => ['integer'],
        ];
    }
}
