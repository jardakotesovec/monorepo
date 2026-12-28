<?php

namespace Doaj\Http;

use App\Http\Requests\ApiRequest;
use App\Models\Journal;
use App\Models\Publication;
use Closure;
use Doaj\Articles;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Validator;

/** Some of the list, by the ids of their versions. */
final class ChooseArticlesRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'publicationIds' => ['required', 'array', 'list', 'max:100'],
            'publicationIds.*' => ['integer', 'distinct'],
        ];
    }

    /** @return list<Closure> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty() && $this->versions()->count() < count($this->input('publicationIds'))) {
                $validator->errors()->add('publicationIds', __('plugins.importexport.common.error.unknownObjects'));
            }
        }];
    }

    /** @return Collection<int, Publication> */
    public function versions(): Collection
    {
        return once(function () {
            /** @var Journal $journal */
            $journal = $this->route('journal');

            return new Articles($journal)->all()->whereKey($this->input('publicationIds'))
                ->with(['submission.journal', 'issue', 'contributors'])->orderBy('publication_id')->get();
        });
    }
}
