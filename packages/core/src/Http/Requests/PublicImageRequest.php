<?php

namespace Pkp\Core\Http\Requests;

use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Pkp\Core\Files\ImageFile;
use Pkp\Core\Files\TextImages;

final class PublicImageRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['file' => [
            'bail', 'required', 'file',
            // By what is in it, not by its name.
            Rule::dimensions()->minWidth(1),
            'mimetypes:'.implode(',', array_keys(TextImages::TYPES)),
            fn (string $attribute, UploadedFile $file, Closure $fail) => ImageFile::isDamaged($file->path()) && $fail('api.publicFiles.400.invalidImage')->translate(),
        ]];
    }

    public function messages(): array
    {
        return [
            'file.dimensions' => __('api.publicFiles.400.invalidImage'),
            'file.mimetypes' => __('api.publicFiles.400.extensionNotSupported', ['fileTypes' => implode(', ', TextImages::TYPES)]),
            'file.uploaded' => __('api.files.400.fileSize', ['maxSize' => ini_get('upload_max_filesize')]),
        ];
    }
}
