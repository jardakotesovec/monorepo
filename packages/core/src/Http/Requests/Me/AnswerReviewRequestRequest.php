<?php

namespace Pkp\Core\Http\Requests\Me;

use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Http\Requests\Concerns\WritesNotice;
use Pkp\Core\Review\CompetingInterests;
use Pkp\Core\Support\CurrentContext;

/** The reviewer accepts or declines. */
final class AnswerReviewRequestRequest extends ApiRequest
{
    use WritesNotice;

    public function rules(CurrentContext $context): array
    {
        $asksForInterests = ! $context->get()->competing_interests->isEmpty();
        $needsConsent = $this->routeIs('*.accept') && ! $context->get()->privacy_statement->isEmpty();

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
