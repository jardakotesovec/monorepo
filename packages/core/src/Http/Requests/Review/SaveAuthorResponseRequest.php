<?php

namespace Pkp\Core\Http\Requests\Review;

use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\ReviewRoundAuthorResponse;
use Pkp\Core\Support\CurrentContext;

final class SaveAuthorResponseRequest extends ApiRequest
{
    public function rules(CurrentContext $context): array
    {
        // The language of the submission has to be there.
        $locales = array_values(array_unique([$this->route('submission')->locale, ...$context->get()->submissionMetadataLocales()]));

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
