<?php

namespace App\Http\Requests\Me;

use App\Enums\OwnReviewView;
use App\Http\Requests\Concerns\FiltersSubmissions;
use App\Http\Requests\ListRequest;
use Illuminate\Validation\Rule;

final class ListOwnReviewsRequest extends ListRequest
{
    use FiltersSubmissions;

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'view' => [Rule::enum(OwnReviewView::class)],
            'sort' => [Rule::in(['submissionId', '-submissionId'])],
            'search' => ['nullable', 'string', 'max:255'],
            // All reviews of one submission, whichever list they are in.
            'submissionId' => ['integer', 'min:1'],
            // Not those of plugins: what they ask for, e.g. the funder, can tell who the authors are.
            ...$this->commonFilterRules($this->route('journal')),
        ];
    }

    public function view(): ?OwnReviewView
    {
        if ($this->has('submissionId') && ! $this->has('view')) {
            return null;
        }

        return OwnReviewView::from($this->validated('view', OwnReviewView::ActionRequired->value));
    }

    public function submissionId(): ?int
    {
        return $this->has('submissionId') ? $this->integer('submissionId') : null;
    }
}
