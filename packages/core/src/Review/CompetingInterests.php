<?php

namespace Pkp\Core\Review;

/** What a reviewer says about competing interests. No text means that there are none. */
final readonly class CompetingInterests
{
    public function __construct(public ?string $text) {}

    /** @return array<string, mixed> of a ReviewAssignment, which also remembers that the question was answered */
    public function attributes(): array
    {
        return ['competing_interests' => filled($this->text) ? $this->text : null, 'competing_interests_declared' => true];
    }
}
