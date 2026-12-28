<?php

namespace App\Http\Requests\Me;

use App\Http\Requests\ApiRequest;

final class ProfileImageRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['uploadId' => $this->uploadRules()];
    }
}
