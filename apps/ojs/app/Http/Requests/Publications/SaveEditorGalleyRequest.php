<?php

namespace App\Http\Requests\Publications;

use Closure;
use Illuminate\Validation\Rule;
use Pkp\Core\Http\Requests\ApiRequest;

final class SaveEditorGalleyRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'locale' => ['required', 'string', Rule::in($this->route('publication')->languages())],
            'html' => ['required_without:uploadId', 'string'],
            'uploadId' => $this->has('html') ? ['prohibited'] : [...$this->uploadRules(), function (string $attribute, mixed $value, Closure $fail) {
                if ($this->upload() && $this->upload()->file_type !== 'application/pdf') {
                    $fail('validator.mimes')->translate(['values' => 'PDF']);
                }
            }],
        ];
    }
}
