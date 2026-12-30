<?php

namespace Pkp\Core\Http\Requests\Submissions;

use Pkp\Core\Http\Requests\ApiRequest;

final class SubmitRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            // Only if the context has a copyright notice.
            'copyrightAgreed' => $this->route('submission')->context->copyright_notice->isEmpty() ? ['boolean'] : ['required', 'accepted'],
        ];
    }
}
