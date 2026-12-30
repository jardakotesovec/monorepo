<?php

namespace Pkp\Core\Http\Requests;

use Closure;
use Illuminate\Support\Str;
use Pkp\Core\Http\Requests\Concerns\TakesWebsiteFiles;
use Pkp\Core\Models\Highlight;
use Pkp\Core\Routing\Page;

final class SaveHighlightRequest extends ApiRequest
{
    use TakesWebsiteFiles;

    public function rules(): array
    {
        return [
            ...$this->fieldRules(Highlight::class),
            'url' => [$this->isMethod('POST') ? 'required' : 'filled', 'string', 'max:2047', $this->isLink(...)],
            ...$this->singleImageRules('image'),
        ];
    }

    /** To another site or to a page of this one, never `javascript:` and the like. */
    private function isLink(string $attribute, mixed $value, Closure $fail): void
    {
        if (! Str::isUrl($value, ['http', 'https']) && Page::local($value) === null) {
            $fail('validator.active_url')->translate();
        }
    }
}
