<?php

namespace Pkp\Core\Http\Requests\Me;

use Pkp\Core\Http\Requests\ApiRequest;

final class ProfileImageRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['uploadId' => $this->uploadRules()];
    }
}
