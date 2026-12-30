<?php

namespace Pkp\Core\Http\Requests\Review;

use Illuminate\Support\Arr;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\ReviewerSuggestion;
use Pkp\Core\Rules\Orcid;
use Pkp\Core\Support\CurrentContext;

final class SaveReviewerSuggestionRequest extends ApiRequest
{
    public function rules(CurrentContext $context): array
    {
        // The language of the submission has to be there.
        $locales = array_values(array_unique([$this->route('submission')->locale, ...$context->get()->submissionMetadataLocales()]));

        return [
            ...$this->fieldRules(ReviewerSuggestion::class, $locales),
            'email' => [$this->isMethod('POST') ? 'required' : 'filled', 'string', 'email', 'max:255'],
            'orcid' => ['nullable', new Orcid],
        ];
    }

    /** @return array<string, mixed> */
    public function changes(): array
    {
        $changes = parent::changes();

        return [
            ...Arr::except($changes, 'orcid'),
            ...array_key_exists('orcid', $changes) ? ['orcid_id' => $changes['orcid']] : [],
        ];
    }
}
