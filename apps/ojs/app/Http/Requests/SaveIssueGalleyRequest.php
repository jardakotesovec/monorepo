<?php

namespace App\Http\Requests;

use App\Models\IssueGalley;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\ApiRequest;
use Pkp\Core\Rules\UnusedPublisherId;
use Pkp\Core\Rules\UrlPath;
use Pkp\Core\Support\CurrentContext;

final class SaveIssueGalleyRequest extends ApiRequest
{
    public function rules(CurrentContext $journal): array
    {
        $isNew = $this->isMethod('POST');

        return [
            ...$this->fieldRules(IssueGalley::class),
            'label' => [$isNew ? 'required' : 'filled', 'string', 'max:255'],
            'locale' => [$isNew ? 'required' : 'filled', 'string', Rule::in(array_filter([...$journal->get()->submissionLocales(), $this->route('galley')?->locale]))],
            'urlPath' => ['nullable', new UrlPath, Rule::unique(IssueGalley::class, 'url_path')
                ->where('issue_id', $this->route('issue')->id)
                ->ignore($this->route('galley'))],
            'publisherId' => ['nullable', 'string', 'max:255', new UnusedPublisherId(IssueGalley::query()
                ->whereIn('issue_id', $journal->get()->issues()->select('issue_id'))
                ->whereKeyNot($this->route('galley')->id ?? 0))],
            'uploadId' => $this->uploadRules($isNew ? 'required' : 'sometimes'),
        ];
    }

    public function messages(): array
    {
        return [
            'label.required' => __('editor.issues.galleyLabelRequired'),
            'locale.required' => __('editor.issues.galleyLocaleRequired'),
            'urlPath.unique' => __('publication.urlPath.duplicate'),
        ];
    }

    public function changes(): array
    {
        return Arr::except(parent::changes(), 'upload_id');
    }
}
