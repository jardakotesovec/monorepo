<?php

namespace Pkp\Core\Http\Requests;

final class UpdatePluginRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['isEnabled' => ['required', 'boolean']];
    }
}
