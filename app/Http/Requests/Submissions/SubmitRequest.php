<?php

namespace App\Http\Requests\Submissions;

use App\Http\Requests\ApiRequest;

final class SubmitRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            // Only if the journal has a copyright notice.
            'copyrightAgreed' => $this->route('submission')->journal->copyright_notice->isEmpty() ? ['boolean'] : ['required', 'accepted'],
        ];
    }
}
