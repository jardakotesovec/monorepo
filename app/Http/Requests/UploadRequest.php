<?php

namespace App\Http\Requests;

use App\Files\Uploads;
use Illuminate\Validation\Validator;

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
                $validator->errors()->add('file', __('api.uploads.quotaReached', ['size' => config('ojs.upload_quota')]));
            }
        }];
    }
}
