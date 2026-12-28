<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\TakesWebsiteFiles;
use App\Models\Highlight;
use App\Routing\Page;
use Closure;
use Illuminate\Support\Str;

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
