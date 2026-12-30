<?php

namespace App\Http\Requests\Publications;

use App\Enums\IssueAssignment;
use App\Enums\PublicationAccess;
use App\Models\Issue;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Http\Requests\Concerns\WritesVersion;

/** The metadata of a version, in which issue it appears and who can read it. */
final class UpdateArticleRequest extends ApiRequest
{
    use WritesVersion;

    public function rules(): array
    {
        return [
            ...$this->versionRules(),
            ...$this->isManager() ? [
                'issueId' => ['nullable', 'integer', Rule::exists(Issue::class, 'issue_id')->where('journal_id', $this->publication()->submission->context_id)],
                'issueAssignment' => ['nullable', $this->enumRule(IssueAssignment::class)],
                'access' => ['filled', $this->enumRule(PublicationAccess::class)],
            ] : [],
        ];
    }

    public function messages(): array
    {
        return ['issueId.exists' => __('publication.invalidIssue')];
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [$this->checkPlace(...), $this->checkVersion(...)];
    }

    public function changes(): array
    {
        $changes = $this->versionChanges();

        if (array_key_exists('access', $changes)) {
            $changes['access_status'] = $this->enumCase(PublicationAccess::class, $changes['access']);
            unset($changes['access']);
        }

        if (array_key_exists('issue_assignment', $changes)) {
            $changes['issue_assignment'] = $this->enumCase(IssueAssignment::class, $changes['issue_assignment']);
        }

        return $changes;
    }

    /** What was chosen has to fit the issue. */
    private function checkPlace(Validator $validator): void
    {
        if ($validator->errors()->isNotEmpty() || ! $assignment = $this->enumCase(IssueAssignment::class, $this->input('issueAssignment'))) {
            return;
        }

        $issue = $this->result()->issue;

        if ($issue === null && $assignment !== IssueAssignment::NoIssue) {
            $validator->errors()->add('issueId', __('publication.required.issue'));
        } elseif ($issue !== null && $assignment->needsPublishedIssue() !== (bool) $issue->published) {
            $validator->errors()->add('issueId', __('publication.issueDoesNotFit'));
        }
    }
}
