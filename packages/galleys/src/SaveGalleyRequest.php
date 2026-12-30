<?php

namespace Pkp\Galleys;

use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Rules\UnusedPublisherId;
use Pkp\Core\Rules\UrlPath;

/** The file is added with POST …/files, `"fileStage": "galley"`. */
final class SaveGalleyRequest extends ApiRequest
{
    public function rules(): array
    {
        $isNew = $this->isMethod('POST');
        $publication = $this->route('publication');
        /** @var Galley|null $galley */
        $galley = $this->route('galley');

        return [
            ...$this->fieldRules(Galley::class),
            'publisherId' => ['nullable', 'string', 'max:255', new UnusedPublisherId(PublicIdentifiers::othersOf(
                $galley ?? $publication->galleys()->make()->setRelation('publication', $publication),
                $publication->submission->context,
            ))],
            'label' => [$isNew ? 'required' : 'filled', 'string', 'max:255'],
            'locale' => [$isNew ? 'required' : 'filled', 'string', Rule::in([...$publication->languages(), $galley?->locale])],
            'urlPath' => ['nullable', new UrlPath, Rule::unique(Galley::class, 'url_path')
                ->where('publication_id', $publication->id)
                ->ignore($galley)],
            'remoteUrl' => ['nullable', 'string', 'url:http,https', 'max:2047'],
        ];
    }

    public function messages(): array
    {
        return ['urlPath.unique' => __('publication.urlPath.duplicate')];
    }
}
