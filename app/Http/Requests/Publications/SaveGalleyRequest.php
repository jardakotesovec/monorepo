<?php

namespace App\Http\Requests\Publications;

use App\Http\Requests\ApiRequest;
use App\Identifiers\PublicIdentifiers;
use App\Models\Galley;
use App\Rules\UnusedPublisherId;
use App\Rules\UrlPath;
use Illuminate\Validation\Rule;

/** The file is added with POST …/files, `"fileStage": "galley"`. */
final class SaveGalleyRequest extends ApiRequest
{
    public function rules(): array
    {
        $isNew = $this->isMethod('POST');
        $publication = $this->route('publication');

        return [
            ...$this->fieldRules(Galley::class),
            'label' => [$isNew ? 'required' : 'filled', 'string', 'max:255'],
            'locale' => [$isNew ? 'required' : 'filled', 'string', Rule::in([...$publication->languages(), $this->route('galley')?->locale])],
            'urlPath' => ['nullable', new UrlPath, Rule::unique(Galley::class, 'url_path')
                ->where('publication_id', $publication->id)
                ->ignore($this->route('galley'))],
            'publisherId' => ['nullable', 'string', 'max:255', new UnusedPublisherId(PublicIdentifiers::othersOf(
                $this->route('galley') ?? $publication->galleys()->make()->setRelation('publication', $publication),
                $publication->submission->journal,
            ))],
            'remoteUrl' => ['nullable', 'string', 'url:http,https', 'max:2047'],
        ];
    }

    public function messages(): array
    {
        return ['urlPath.unique' => __('publication.urlPath.duplicate')];
    }
}
