<?php

namespace App\Http\Requests;

use App\Models\Section;
use App\Support\CurrentJournal;
use Illuminate\Validation\Rule;

/** The whole table of contents in its new order. */
final class ArrangeIssueRequest extends ApiRequest
{
    public function rules(CurrentJournal $journal): array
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
