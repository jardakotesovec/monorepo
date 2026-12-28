<?php

namespace App\Http\Requests;

use App\Enums\PublicationAccess;

final class UpdateIssueArticleRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['access' => ['required', $this->enumRule(PublicationAccess::class)]];
    }

    public function access(): PublicationAccess
    {
        return $this->enumCase(PublicationAccess::class, $this->validated('access'));
    }
}
