<?php

namespace App\Http\Requests;

use App\Dois\DoiInventory;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Submission;
use Illuminate\Support\Collection;
use Illuminate\Validation\Validator;

/** Submissions and issues of the journal, chosen in the list of DOIs. */
final class DoiSubjectsRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'submissionIds' => ['array', 'list', 'max:100', 'required_without:issueIds'],
            'submissionIds.*' => ['integer', 'distinct'],
            'issueIds' => ['array', 'list', 'max:100', 'required_without:submissionIds'],
            'issueIds.*' => ['integer', 'distinct'],
        ];
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty() && $this->subjects()->count() < count($this->input('submissionIds', [])) + count($this->input('issueIds', []))) {
                $validator->errors()->add($this->has('submissionIds') ? 'submissionIds' : 'issueIds', __('api.dois.400.invalidPubObjectIncluded'));
            }
        }];
    }

    /** @return Collection<int, Submission|Issue> */
    public function subjects(): Collection
    {
        return once(function () {
            /** @var Journal $journal */
            $journal = $this->route('journal');

            return Submission::query()->where('context_id', $journal->id)->whereKey($this->input('submissionIds', []))
                ->with(DoiInventory::RELATIONS)->orderBy('submission_id')->get()->toBase()
                ->concat(Issue::query()->where('journal_id', $journal->id)->whereKey($this->input('issueIds', []))
                    ->with('doi')->orderBy('issue_id')->get());
        });
    }
}
