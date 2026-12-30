<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Validator;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;

/** Submissions that were never handed in. */
final class DeleteDraftsRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'max:100'],
            'ids.*' => ['integer', 'distinct'],
        ];
    }

    /** @return list<\Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $deletable = $this->drafts()->filter(fn (Submission $submission) => $this->user()->can('delete', $submission))->modelKeys();

            // The same answer for one that does not exist.
            foreach ($this->input('ids') as $index => $id) {
                if (! in_array((int) $id, $deletable, true)) {
                    $validator->errors()->add("ids.$index", __('validation.exists', ['attribute' => "ids.$index"]));
                }
            }
        }];
    }

    /** @return Collection<int, Submission> */
    public function drafts(): Collection
    {
        /** @var Context $context */
        $context = $this->route('context');

        return Submission::query()
            ->whereBelongsTo($context)
            ->whereNot('submission_progress', '')
            ->with('context')
            ->findMany(array_map(intval(...), $this->input('ids')));
    }
}
