<?php

namespace Pkp\Core\Http\Requests;

final class ResetEmailTemplatesRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['deleteAdditional' => ['boolean']];
    }
}
