<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Models\LibraryFile;

/** @mixin LibraryFile */
final class LibraryFileResource extends Resource
{
    protected array $abilities = ['update', 'delete'];

    public function toArray(Request $request): array
    {
        $context = $request->route('context');

        return [
            'id' => $this->id,
            'submissionId' => $this->submission_id,
            'type' => $this->enum($this->type),
            ...$this->fields(),
            'fileName' => $this->original_file_name,
            // The name with which it is downloaded, and sent with an email.
            'downloadName' => $this->resource->downloadName(),
            'mimeType' => $this->file_type,
            'size' => $this->file_size,
            'isPublic' => (bool) $this->public_access,
            // For everybody, without signing in.
            'publicUrl' => $this->public_access ? route('libraryFiles.public', [$context, $this->id]) : null,
            'createdAt' => $this->date_uploaded->toIso8601String(),
            'updatedAt' => $this->date_modified->toIso8601String(),
            'url' => $this->submission_id === null
                ? route('api.contexts.libraryFiles.content', [$context, $this->id])
                : route('api.contexts.submissions.libraryFiles.content', [$context, $this->submission_id, $this->id]),
            ...$this->can(),
        ];
    }
}
