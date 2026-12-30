<?php

namespace Pkp\Core\Http\Requests\Review;

use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\User;

final class ShowNewAssignmentRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['reviewerId' => ['nullable', 'integer', function (string $attribute, mixed $value, callable $fail) {
            if ($this->reviewer() === null) {
                $fail('validation.exists')->translate();
            }
        }]];
    }

    public function reviewer(): ?User
    {
        return once(fn () => is_numeric($this->input('reviewerId'))
            ? User::query()->ofContext($this->route('context'))->find($this->integer('reviewerId'))
            : null);
    }
}
