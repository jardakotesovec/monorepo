<?php

namespace App\Http\Requests;

use App\Models\PublicationFormat;
use App\Onix\CodeList;
use App\Rules\OnixCode;
use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Rules\UnusedPublisherId;
use Pkp\Core\Rules\UrlPath;

/** The files are added with POST …/files, `"fileStage": "galley"` and `"publicationFormatId"`. */
final class SavePublicationFormatRequest extends ApiRequest
{
    protected const array ATTRIBUTES = ['isPhysical' => 'physical_format'];

    public function rules(): array
    {
        $publication = $this->route('publication');
        $format = $this->route('publicationFormat');

        return [
            ...$this->fieldRules(PublicationFormat::class, $publication->languages()),
            'publisherId' => ['nullable', 'string', 'max:255', new UnusedPublisherId(PublicIdentifiers::othersOf(
                $this->route('publicationFormat') ?? $publication->publicationFormats()->make()->setRelation('publication', $publication),
                $publication->submission->context,
            ))],
            'isPhysical' => ['boolean'],
            // Without one a new format is a digital one or a paperback.
            'entryKey' => ['filled', new OnixCode(CodeList::ProductForms)],
            'isbn13' => ['nullable', 'string', 'max:255'],
            'isbn10' => ['nullable', 'string', 'max:255'],
            'isAvailable' => ['boolean'],
            'remoteUrl' => ['nullable', 'string', 'url:http,https', 'max:2047'],
            'urlPath' => ['nullable', new UrlPath, Rule::unique(PublicationFormat::class, 'url_path')->where('publication_id', $publication->id)->ignore($format)],
        ];
    }

    public function messages(): array
    {
        return ['urlPath.unique' => __('publication.urlPath.duplicate')];
    }
}
