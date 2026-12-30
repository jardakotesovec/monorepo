<?php

namespace Pkp\Core\Http\Requests;

final class ListAnnouncementsRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'search' => ['nullable', 'string', 'max:255'],
            'typeIds' => ['array', 'list'],
            'typeIds.*' => ['integer'],
            'isActive' => ['boolean'],
        ];
    }
}
