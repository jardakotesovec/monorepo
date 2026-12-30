<?php

namespace Pkp\Core\Submissions;

use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\Submission;

/**
 * What an application asks at the start of a submission beside its language, its section and the role of the author.
 * This one asks nothing. An application that asks binds a class of its own in its TopicServiceProvider.
 */
class StartQuestions
{
    /** @return array<string, mixed> for the API: what was answered for a submission */
    public function answersOf(Submission $submission): array
    {
        return [];
    }

    /** @return array<string, list<mixed>> what an answer can be, by name in the API. At the start all are required, later they can be changed one by one. */
    public function rules(ApiRequest $request): array
    {
        return [];
    }

    /** @return array<string, mixed> attributes of the submission, for the answers that were sent */
    public function answers(ApiRequest $request): array
    {
        return [];
    }
}
