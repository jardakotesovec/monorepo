<?php

namespace App\Http\Requests;

use App\Enums\WorkType;
use App\Onix\CodeList;
use App\Rules\OnixCode;
use Pkp\Core\Http\Requests\ApiRequest;

/** What a book is in all its versions. */
final class UpdateBookSettingsRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'workType' => [$this->enumRule(WorkType::choices())],
            'hasChapterDates' => ['boolean'],
            'audience' => ['nullable', new OnixCode(CodeList::Audiences)],
            'audienceRangeQualifier' => ['nullable', new OnixCode(CodeList::AudienceRangeQualifiers)],
            'audienceRangeFrom' => ['nullable', new OnixCode(CodeList::AudienceRanges)],
            'audienceRangeTo' => ['nullable', new OnixCode(CodeList::AudienceRanges)],
            'audienceRangeExact' => ['nullable', new OnixCode(CodeList::AudienceRanges)],
        ];
    }

    public function changes(): array
    {
        $changes = parent::changes();

        if (isset($changes['work_type'])) {
            $changes['work_type'] = $this->enumCase(WorkType::class, $changes['work_type']);
        }

        return $changes;
    }
}
