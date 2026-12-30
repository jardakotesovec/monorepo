<?php

namespace App\Http\Requests;

use App\Models\Chapter;
use App\Models\PublicationFormat;
use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Rules\UnusedPublisherId;

final class SaveChapterRequest extends ApiRequest
{
    public function rules(): array
    {
        $publication = $this->route('publication');

        return [
            ...$this->fieldRules(Chapter::class, $publication->languages()),
            'publisherId' => ['nullable', 'string', 'max:255', new UnusedPublisherId(PublicIdentifiers::othersOf(
                $this->route('chapter') ?? $publication->chapters()->make()->setRelation('publication', $publication),
                $publication->submission->context,
            ))],
            'contributorIds' => ['array', 'list'],
            'contributorIds.*' => ['integer', 'distinct', Rule::exists(Contributor::class, 'author_id')->where('publication_id', $publication->id)],
            // Of the publication formats. Authors see them, but do not change them.
            ...$this->user()->can('manageGalleys', $publication) ? [
                'fileIds' => ['array', 'list'],
                'fileIds.*' => ['integer', 'distinct', Rule::in(PublicationFormat::filesOf($publication)->pluck('submission_file_id'))],
            ] : [],
        ];
    }
}
