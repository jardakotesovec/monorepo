<?php

namespace App\Http\Resources;

use App\Files\Terms;
use App\Models\IdentificationCode;
use App\Models\PublicationFormat;
use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Http\Resources\SubmissionFileResource;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Queries\SubmissionFileQuery;

/** @mixin PublicationFormat */
final class PublicationFormatResource extends Resource
{
    protected array $abilities = ['update', 'delete'];

    /** @return array<array-key, mixed> to load before */
    public static function relations(): array
    {
        return ['doi', 'identificationCodes', 'files' => fn ($files) => $files->with(SubmissionFileQuery::relations())];
    }

    public function toArray(Request $request): array
    {
        /** @var Press $press */
        $press = $request->route('context');

        return [
            'id' => $this->id,
            'publicationId' => $this->publication_id,
            ...$this->fields(),
            'isPhysical' => $this->physical_format,
            'entryKey' => $this->entry_key,
            'isbn13' => $this->code(IdentificationCode::ISBN_13),
            'isbn10' => $this->code(IdentificationCode::ISBN_10),
            'isAvailable' => $this->resource->isOffered(),
            'remoteUrl' => $this->remote_url,
            'urlPath' => $this->url_path,
            'doi' => $this->doi?->doi,
            'files' => SubmissionFileResource::collection($this->files),
            // On which terms readers get each of them while the format is available.
            'fileTerms' => $this->files->map(fn (SubmissionFile $file) => [
                'fileId' => $file->id, 'salesType' => $this->enum(Terms::of($file)), 'price' => Terms::price($file), 'currency' => $press->currency,
            ])->values(),
            ...$this->can(),
        ];
    }
}
