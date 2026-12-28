<?php

namespace App\Http\Requests;

final class ResetEmailTemplatesRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['deleteAdditional' => ['boolean']];
    }
}
