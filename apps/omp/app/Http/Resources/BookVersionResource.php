<?php

namespace App\Http\Resources;

use App\Onix\CodeList;
use App\Onix\CodeLists;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Http\Resources\Publications\PublicationResource;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\Publication;

/**
 * One version of a book: that of the core, and its place in a series and what the press was when it was published. Load PublicationResource::relations() before.
 *
 * @mixin Publication
 */
final class BookVersionResource extends Resource
{
    public function toArray(Request $request): array
    {
        $version = new PublicationResource($this->resource);

        return [
            ...$version->toArray($request),
            // Reviewers get neither.
            ...Gate::allows('viewDetails', $this->resource) ? [
                'seriesPosition' => $this->series_position,
                'codeTypeName' => app(CodeLists::class)->name(CodeList::PublisherCodeTypes, $this->code_type),
                'requirements' => [...$version->requirements(), ...$this->requirementsOfPresses()],
            ] : [],
        ];
    }

    /** @return array{thema: string, currency: ?string, formatDoi: bool, chapterPublisherId: bool, formatPublisherId: bool} what the forms of a book need to know besides */
    private function requirementsOfPresses(): array
    {
        $press = $this->submission->context;
        $enabled = $press->enable_publisher_id;

        return [
            'thema' => $this->enum($press->thema),
            'currency' => $press->currency,
            'formatDoi' => $press->enable_dois && in_array('representation', $press->enabled_doi_types, true),
            'chapterPublisherId' => in_array('chapter', $enabled, true),
            'formatPublisherId' => in_array('representation', $enabled, true),
        ];
    }
}
