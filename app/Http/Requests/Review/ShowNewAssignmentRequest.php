<?php

namespace App\Http\Requests\Review;

use App\Http\Requests\ApiRequest;
use App\Models\User;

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
            ? User::query()->ofJournal($this->route('journal'))->find($this->integer('reviewerId'))
            : null);
    }
}
