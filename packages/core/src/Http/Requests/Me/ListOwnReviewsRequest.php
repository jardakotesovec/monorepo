<?php

namespace Pkp\Core\Http\Requests\Me;

use Illuminate\Validation\Rule;
use Pkp\Core\Enums\OwnReviewView;
use Pkp\Core\Http\Requests\Concerns\FiltersSubmissions;
use Pkp\Core\Http\Requests\ListRequest;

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
            ...$this->commonFilterRules($this->route('context')),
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
