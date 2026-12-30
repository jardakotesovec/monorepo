<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Validation\Validator;
use Pkp\Core\Files\Uploads;

final class UploadRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['file' => ['required', 'file']];
    }

    /** @return list<callable> */
    public function after(Uploads $uploads): array
    {
        return [function (Validator $validator) use ($uploads) {
            if (! $uploads->hasSpaceFor($this->user())) {
                $validator->errors()->add('file', __('api.uploads.quotaReached', ['size' => config('pkp.upload_quota')]));
            }
        }];
    }
}
