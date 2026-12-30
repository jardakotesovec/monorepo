<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Pkp\Core\Enums\LibraryFileType;
use Pkp\Core\Models\LibraryFile;

final class SaveLibraryFileRequest extends ApiRequest
{
    protected const array ATTRIBUTES = ['isPublic' => 'public_access'];

    public function rules(): array
    {
        $isNew = $this->isMethod('POST');

        return [
            'uploadId' => $this->uploadRules($isNew ? 'required' : 'sometimes'),
            'type' => [$isNew ? 'required' : 'filled', $this->enumRule(LibraryFileType::class)],
            ...$this->fieldRules(LibraryFile::class),
            // Authors add files to the library of their submission, and must not publish them on the address of the context.
            'isPublic' => [Rule::prohibitedIf($this->route('submission') !== null), 'boolean'],
        ];
    }

    public function changes(): array
    {
        $changes = Arr::except(parent::changes(), 'upload_id');

        return isset($changes['type'])
            ? [...$changes, 'type' => $this->enumCase(LibraryFileType::class, $changes['type'])]
            : $changes;
    }
}
