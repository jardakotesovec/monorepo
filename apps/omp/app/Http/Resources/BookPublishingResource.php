<?php

namespace App\Http\Resources;

use App\Identifiers\KindsOfPresses;
use App\Models\Chapter;
use App\Models\PublicationFormat;
use Illuminate\Http\Request;
use Pkp\Core\Actions\Publications\PublishOnDate;
use Pkp\Core\Extensions\Contracts\PublicIdentifier;
use Pkp\Core\Http\Resources\Publications\PublishingResource;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Localization\Dates;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Publications\ProblemList;

/**
 * Everything for the window in which a book is published: that of the core, whether it goes online now or later, and its URNs. The
 * same loaded relations as PublicationResource.
 *
 * @mixin Publication
 */
final class BookPublishingResource extends Resource
{
    public function __construct(Publication $publication, private readonly ProblemList $problems, private readonly ProblemList $warnings)
    {
        parent::__construct($publication);
    }

    public function toArray(Request $request): array
    {
        $waits = PublishOnDate::waits($this->resource);
        $message = $waits
            ? __('publication.publish.confirmation.scheduled', ['date' => e(Dates::long($this->date_published, $this->submission->context))])
            : __('publication.publish.confirmation');

        return [
            ...new PublishingResource($this->resource, $this->problems, $this->warnings, $message)->toArray($request),
            'outcome' => $waits ? 'scheduled' : 'published',
            /** @var list<array{title: string, item: string, value: string|null}> Public identifiers beside the DOI, with null for what has none yet. Nobody gives them out later. */
            'identifiers' => $this->identifiers($this->resource),
        ];
    }

    /** @return list<array{title: string, item: string, value: string|null}> */
    private function identifiers(Publication $book): array
    {
        $book->loadMissing('chapters', 'publicationFormats.files');
        $kinds = [IdentifiedKind::WORK, KindsOfPresses::CHAPTER, IdentifiedKind::REPRESENTATION, IdentifiedKind::FILE];
        $identifiers = array_map(fn (string $kind) => app(PublicIdentifiers::class)->for($kind, $book->submission->context), array_combine($kinds, $kinds));
        $describe = fn (string $kind, Model $item, string $name) => array_map(fn (PublicIdentifier $identifier) => [
            'title' => $identifier->title(), 'item' => $name, 'value' => $item->getAttribute($identifier->name()) ?: null,
        ], $identifiers[$kind]);

        return [
            ...$describe(IdentifiedKind::WORK, $book, __('common.publication')),
            ...$book->chapters->flatMap(fn (Chapter $chapter) => $describe(KindsOfPresses::CHAPTER, $chapter, $chapter->fullTitle())),
            ...$book->publicationFormats->flatMap(fn (PublicationFormat $format) => [
                ...$describe(IdentifiedKind::REPRESENTATION, $format, (string) $format->name),
                ...$format->files->flatMap(fn (SubmissionFile $file) => $describe(IdentifiedKind::FILE, $file, "$format->name / $file->name")),
            ]),
        ];
    }
}
