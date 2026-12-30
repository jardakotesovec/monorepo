<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Decisions\DecisionInput;
use Pkp\Core\Decisions\Decisions;
use Pkp\Core\Decisions\Letter;
use Pkp\Core\Decisions\PossibleDecision;
use Pkp\Core\Http\Requests\Concerns\AttachesFiles;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Rules\HasText;

/** A decision with everything that belongs to it. GET possibleDecisions/{type} says what can be sent. */
final class RecordDecisionRequest extends ApiRequest
{
    use AttachesFiles;

    /** Asked first, because what can be sent depends on it. */
    public function authorize(): bool
    {
        $possible = $this->possible();

        if ($possible) {
            Gate::authorize('create', [Decision::class, $possible->submission, $possible->type]);
        }

        $possible?->assertPossible(is_int($this->input('reviewRoundId')) ? $this->input('reviewRoundId') : null);

        return true;
    }

    public function rules(): array
    {
        $possible = $this->possible();
        $hasFee = $possible?->fee() !== null;

        return [
            'decision' => ['required', $this->enumRule(app(Decisions::class)->kinds())],
            // The round that the editor sees. If another has begun since, the decision is refused.
            'reviewRoundId' => ['nullable', 'integer'],
            'letters' => ['array:authors,reviewers,editors'],
            ...$this->letterRules('authors', $possible?->authors() ?? collect()),
            ...$this->letterRules('reviewers', $this->reviewers()),
            ...$this->letterRules('editors', $possible?->decidingEditors() ?? collect(), $possible?->rules->isRecommendation() ? 'required' : 'nullable'),
            'fileIds' => ['array'],
            'fileIds.*' => ['integer:strict', 'distinct', Rule::in($possible?->files($this->user())->modelKeys() ?? [])],
            'requestFee' => [Rule::requiredIf($hasFee), Rule::prohibitedIf(! $hasFee), 'boolean'],
        ];
    }

    public function possible(): ?PossibleDecision
    {
        /** @var Submission $submission */
        $submission = $this->route('submission');
        $type = app(Decisions::class)->named($this->input('decision'));

        return $type === null ? null : once(fn () => new PossibleDecision($submission, $type));
    }

    public function details(): DecisionInput
    {
        $fileIds = $this->validated('fileIds', []);

        return new DecisionInput(
            toAuthors: $this->letter('authors'),
            toReviewers: $this->letter('reviewers'),
            toEditors: $this->letter('editors'),
            files: $fileIds === [] ? [] : $this->possible()->files($this->user())->only($fileIds),
            requestFee: $this->validated('requestFee'),
            // Of two that arrive at the same time, the second one would decide about the round that the first has opened.
            reviewRoundId: $this->validated('reviewRoundId') ?? $this->possible()->round?->id,
        );
    }

    /**
     * @param  Collection<int, User>  $recipients
     * @return array<string, list<mixed>>
     */
    private function letterRules(string $to, Collection $recipients, string $presence = 'nullable'): array
    {
        $name = "letters.$to";

        /** @var Submission $submission */
        $submission = $this->route('submission');

        return [
            $name => [$recipients->isEmpty() ? 'prohibited' : $presence, 'array:subject,body,locale,recipientIds,cc,bcc,uploadIds,submissionFileIds,libraryFileIds'],
            "$name.subject" => ["required_with:$name", 'string', 'max:255'],
            "$name.body" => ["required_with:$name", 'string', new HasText],
            "$name.locale" => ['nullable', Rule::in($submission->context->locales())],
            "$name.recipientIds" => ['array', 'min:1'],
            "$name.recipientIds.*" => ['integer:strict', 'distinct', Rule::in($recipients->pluck('user_id'))],
            "$name.cc" => ['array', 'max:20'],
            "$name.cc.*" => ['email'],
            "$name.bcc" => ['array', 'max:20'],
            "$name.bcc.*" => ['email'],
            ...$this->attachmentRules("$name.", PossibleDecision::attachableStages($submission->stage_id), withLibrary: true),
        ];
    }

    private function letter(string $to): ?Letter
    {
        $letter = $this->validated("letters.$to");

        return $letter === null ? null : new Letter(
            subject: $letter['subject'],
            body: $letter['body'],
            locale: $letter['locale'] ?? null,
            recipientIds: $letter['recipientIds'] ?? null,
            cc: $letter['cc'] ?? [],
            bcc: $letter['bcc'] ?? [],
            files: $this->attachments("letters.$to."),
        );
    }

    /** @return Collection<int, User> none if the editor must not know them */
    private function reviewers(): Collection
    {
        return $this->user()->accessTo($this->route('submission'))->has(SubmissionPermission::ViewReviewerIdentity)
            ? $this->possible()?->reviews()->pluck('reviewer') ?? collect()
            : collect();
    }
}
