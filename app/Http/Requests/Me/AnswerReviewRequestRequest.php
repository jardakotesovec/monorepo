<?php

namespace App\Http\Requests\Me;

use App\Http\Requests\ApiRequest;
use App\Http\Requests\Concerns\WritesNotice;
use App\Review\CompetingInterests;
use App\Support\CurrentJournal;

/** The reviewer accepts or declines. */
final class AnswerReviewRequestRequest extends ApiRequest
{
    use WritesNotice;

    public function rules(CurrentJournal $journal): array
    {
        $asksForInterests = ! $journal->get()->competing_interests->isEmpty();
        $needsConsent = $this->routeIs('*.accept') && ! $journal->get()->privacy_statement->isEmpty();

        return [
            // An empty text means that there are none.
            'competingInterests' => $asksForInterests && $this->routeIs('*.accept') ? ['present', 'nullable', 'string'] : ['nullable', 'string'],
            'privacyConsent' => $needsConsent ? ['required', 'accepted'] : ['boolean'],
            ...$this->routeIs('*.decline') ? $this->messageRules('nullable') : [],
        ];
    }

    public function interests(): ?CompetingInterests
    {
        return $this->has('competingInterests') ? new CompetingInterests($this->validated('competingInterests')) : null;
    }

    /** @return array{subject: string, body: string}|null */
    public function message(): ?array
    {
        return $this->validated('message');
    }
}
