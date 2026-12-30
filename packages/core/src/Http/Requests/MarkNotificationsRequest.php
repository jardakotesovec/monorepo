<?php

namespace Pkp\Core\Http\Requests;

/** For one notification, or for several with `ids`. Without `ids` it means all. */
final class MarkNotificationsRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'isRead' => ['required', 'boolean'],
            ...($this->route('notification') === null ? [
                'ids' => ['sometimes', 'array', 'max:100'],
                'ids.*' => ['integer'],
            ] : []),
        ];
    }
}
