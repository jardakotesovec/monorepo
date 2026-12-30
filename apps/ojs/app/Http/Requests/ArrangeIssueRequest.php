<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Models\Section;
use Pkp\Core\Support\CurrentContext;

/** The whole table of contents in its new order. */
final class ArrangeIssueRequest extends ApiRequest
{
    public function rules(CurrentContext $journal): array
    {
        return [
            'sections' => ['present', 'array', 'list'],
            'sections.*' => ['array:sectionId,submissionIds'],
            'sections.*.sectionId' => ['required', 'integer', 'distinct', Rule::exists(Section::class, 'section_id')->where('journal_id', $journal->id())],
            'sections.*.submissionIds' => ['present', 'array', 'list'],
            'sections.*.submissionIds.*' => ['integer', 'distinct'],
        ];
    }
}
