<?php

namespace App\Http\Requests\Review;

use App\Http\Requests\ApiRequest;
use App\Models\ReviewRoundAuthorResponse;
use App\Support\CurrentJournal;
use Illuminate\Validation\Rule;

final class SaveAuthorResponseRequest extends ApiRequest
{
    public function rules(CurrentJournal $journal): array
    {
        // The language of the submission has to be there.
        $locales = array_values(array_unique([$this->route('submission')->locale, ...$journal->get()->submissionMetadataLocales()]));

        return [
            ...$this->fieldRules(ReviewRoundAuthorResponse::class, $locales, only: ['text']),
            'contributorIds' => [$this->isMethod('POST') ? 'required' : 'filled', 'array', 'list'],
            'contributorIds.*' => ['integer', 'distinct', Rule::exists('authors', 'author_id')->where('publication_id', $this->route('reviewRound')->publication_id)],
        ];
    }

    /** @return array<string, string|null>|null by locale */
    public function text(): ?array
    {
        return $this->validated('text');
    }

    /** @return list<int>|null */
    public function contributorIds(): ?array
    {
        return $this->has('contributorIds') ? array_map(intval(...), $this->validated('contributorIds')) : null;
    }
}
