<?php

namespace App\Http\Requests;

final class UpdatePluginRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['isEnabled' => ['required', 'boolean']];
    }
}
