<?php

namespace App\Access;

use App\Extensions\Contracts\ScreeningRule;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/**
 * Who may post a preprint, make a new version of it and take it offline.
 *
 * Moderators always. Authors can post and make versions by themselves if the server lets them and no rule of a plugin
 * objects, but not what a moderator has declined or taken offline. They never take anything offline.
 */
final readonly class Posting
{
    public function __construct(private AccessResolver $access, private Extensions $extensions) {}

    /** Whether somebody can post a preprint: now, or a draft as soon as it is submitted. */
    public function canPost(User $user, Publication $publication): bool
    {
        return $this->isModerator($user, $publication->submission)
            || ($this->isLeftTo($user, $publication->submission) && $this->problems($user, $publication->submission) === []);
    }

    /** Also to end the waiting for a date. */
    public function canTakeOffline(User $user, Publication $publication): bool
    {
        return $this->isModerator($user, $publication->submission);
    }

    public function isModerator(User $user, Submission $submission): bool
    {
        return $this->access->submission($user, $submission)->has(SubmissionPermission::Publish, WorkflowStage::Production);
    }

    /**
     * What the policies of the core refuse to authors, and a server can leave to them. The provider has Laravel ask this
     * before the policies.
     *
     * @param  array<array-key, mixed>  $arguments
     * @return true|null null leaves it to the policy
     */
    public function allowsAuthor(User $user, string $ability, array $arguments): ?true
    {
        $item = $arguments[0] ?? null;
        $submission = match (true) {
            $ability === 'publish' && $item instanceof Publication => $item->submission,
            $ability === 'createVersion' && $item instanceof Submission => $item,
            default => null,
        };

        return $submission !== null && ! $submission->isDraft() && $this->isLeftTo($user, $submission) ? true : null;
    }

    /** @return list<string> what the rules object to. A moderator stands above them. */
    public function problems(User $user, Submission $submission): array
    {
        if ($this->isModerator($user, $submission)) {
            return [];
        }

        return array_values(array_filter(array_map(fn (ScreeningRule $rule) => $rule->problem($user, $submission), $this->rules())));
    }

    /** @return list<ScreeningRule> */
    public function rules(): array
    {
        return $this->extensions->allOrFail(ScreeningRule::class);
    }

    private function isLeftTo(User $user, Submission $submission): bool
    {
        return $submission->context->authors_can_post
            && $submission->status !== SubmissionStatus::Declined
            && ! $submission->taken_offline
            && $this->access->submission($user, $submission)->isAuthor();
    }
}
