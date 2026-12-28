<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AttachesFiles;
use App\Http\Requests\Concerns\NamesUserGroup;
use App\Models\EditorialTaskTemplate;
use App\Models\StageAssignment;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\TemporaryFile;
use App\Models\User;
use App\Queries\ParticipantCandidates;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Somebody who shall work on a submission, and a message that begins a discussion with them. */
final class AssignParticipantRequest extends ApiRequest
{
    use AttachesFiles;
    use NamesUserGroup;

    public function rules(): array
    {
        return [
            'userGroupId' => ['bail', 'required', 'integer:strict', $this->isAssignable()],
            'userId' => ['bail', 'required', 'integer:strict'],
            // For editors. By default as the group says.
            'recommendOnly' => $this->user()->can('limitDecisions', [StageAssignment::class, $this->submission()]) ? ['boolean'] : ['prohibited'],
            'canChangeMetadata' => ['boolean'],
            'message' => ['array:title,text,templateId,uploadIds,submissionFileIds'],
            'message.title' => [Rule::requiredIf($this->has('message')), 'string', 'max:255'],
            'message.text' => [Rule::requiredIf($this->has('message')), 'string', 'max:65535'],
            // The prepared message it was made from.
            'message.templateId' => ['integer:strict', Rule::exists(EditorialTaskTemplate::class, 'edit_task_template_id')->where('context_id', $this->submission()->context_id)],
            ...$this->attachmentRules('message.'),
        ];
    }

    /** @return list<\Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty() && ! $this->isCandidate($this->integer('userId'))) {
                $validator->errors()->add('userId', __('editor.submission.addStageParticipant.form.userRequired'));
            }
        }];
    }

    public function person(): User
    {
        return User::query()->findOrFail($this->validated('userId'));
    }

    /** @return list<TemporaryFile|SubmissionFile> */
    public function files(): array
    {
        return $this->attachments('message.');
    }

    private function isCandidate(int $userId): bool
    {
        return ($userId !== $this->user()->id || $this->user()->can('assignOneself', [StageAssignment::class, $this->submission()]))
            && new ParticipantCandidates($this->submission(), $this->userGroup())->contains($userId);
    }

    private function submission(): Submission
    {
        /** @var Submission */
        return $this->route('submission');
    }
}
