<?php

namespace Pkp\Core\Http\Requests\Publications;

use Pkp\Core\Enums\VocabularyType;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Rules\LocaleCode;

final class SuggestTermsRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            // What reviewers are interested in is not for authors.
            'vocabulary' => ['required', $this->enumRule([
                VocabularyType::Keywords, VocabularyType::Subjects, VocabularyType::Disciplines, VocabularyType::SupportingAgencies,
            ])],
            'locale' => ['string', new LocaleCode],
            'search' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function vocabulary(): VocabularyType
    {
        return $this->enumCase(VocabularyType::class, $this->validated('vocabulary'));
    }
}
