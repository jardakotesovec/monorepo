<?php

namespace App\Http\Requests\Review;

use App\Http\Requests\ApiRequest;
use App\Models\ReviewerSuggestion;
use App\Rules\Orcid;
use App\Support\CurrentJournal;
use Illuminate\Support\Arr;

final class SaveReviewerSuggestionRequest extends ApiRequest
{
    public function rules(CurrentJournal $journal): array
    {
        // The language of the submission has to be there.
        $locales = array_values(array_unique([$this->route('submission')->locale, ...$journal->get()->submissionMetadataLocales()]));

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
