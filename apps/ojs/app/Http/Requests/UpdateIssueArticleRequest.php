<?php

namespace App\Http\Requests;

use App\Enums\PublicationAccess;
use Pkp\Core\Http\Requests\ApiRequest;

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
