<?php

namespace Pkp\Core\Http\Requests;

final class ListNotificationsRequest extends ListRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'isRead' => ['boolean']];
    }

    public function isRead(): ?bool
    {
        return $this->has('isRead') ? $this->boolean('isRead') : null;
    }
}
