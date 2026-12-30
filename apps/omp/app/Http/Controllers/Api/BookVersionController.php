<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\UpdateBookRequest;
use App\Http\Resources\BookPublishingResource;
use App\Http\Resources\BookVersionResource;
use App\Models\PublicationFormat;
use App\Publications\ContentsOfVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Pkp\Core\Actions\Publications\CreateVersion;
use Pkp\Core\Actions\Publications\NumberVersion;
use Pkp\Core\Actions\Publications\PublishOnDate;
use Pkp\Core\Actions\Publications\UnpublishPublication;
use Pkp\Core\Actions\Publications\UpdatePublication;
use Pkp\Core\Http\Requests\Publications\VersionRequest;
use Pkp\Core\Http\Resources\Publications\PublicationResource;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Publications\ProblemList;
use Pkp\Core\Publications\PublishingCheck;

/** The versions of a book: changing, copying and publishing them. The list of them is a part of the submission. */
final readonly class BookVersionController
{
    public function __construct(private PublishingCheck $check) {}

    public function show(Press $context, Submission $submission, Publication $publication): BookVersionResource
    {
        return new BookVersionResource($publication->load(PublicationResource::relations()));
    }

    public function update(UpdateBookRequest $request, Press $context, Submission $submission, Publication $publication, UpdatePublication $update): BookVersionResource
    {
        $update->handle($publication, $request->changes(), $request->user());

        return $this->describe($publication);
    }

    /** A new version made from this one, with copies of its chapters and publication formats. */
    public function store(VersionRequest $request, Press $context, Submission $submission, Publication $publication, CreateVersion $create, ContentsOfVersion $contents): JsonResponse
    {
        $version = $create->handle(
            $publication,
            $request->stage(),
            $request->boolean('isMinor', true),
            $request->user(),
            copy: $contents->copy(...),
            reviewRoundIds: $request->validated('reviewRoundIds'),
        );

        return $this->describe($version)->response()->setStatusCode(201);
    }

    /** Say what kind of version this is. It gets the next number of its kind. */
    public function number(VersionRequest $request, Press $context, Submission $submission, Publication $publication, NumberVersion $number): BookVersionResource
    {
        $number->handle($publication, $request->stage(), $request->boolean('isMinor', true), $request->user());

        return $this->describe($publication);
    }

    /** Whether it can go online, and what an editor should know before. */
    public function publishing(Request $request, Press $context, Submission $submission, Publication $publication): BookPublishingResource
    {
        return new BookPublishingResource($publication, ...$this->check($publication->load(PublicationResource::relations()), $request->user()));
    }

    /** It goes online at once, or on its date if that is still to come. */
    public function publish(Request $request, Press $context, Submission $submission, Publication $publication, PublishOnDate $publish): BookVersionResource
    {
        $this->check->stop($publication, $this->check($publication, $request->user())['problems']);
        $publish->handle($publication, $request->user());

        return $this->describe($publication);
    }

    public function unpublish(Request $request, Press $context, Submission $submission, Publication $publication, UnpublishPublication $unpublish): BookVersionResource
    {
        $unpublish->handle($publication, $request->user());

        return $this->describe($publication);
    }

    /**
     * What stands in the way of a book: the reasons of the core and of plugins, then those of a press.
     *
     * @return array{problems: ProblemList, warnings: ProblemList}
     */
    private function check(Publication $publication, User $user): array
    {
        $found = $this->check->check($publication, $user);
        $formats = $publication->publicationFormats()->get();

        // It can be published without anything to read or buy, but hardly anybody wants that.
        if (! $formats->contains(fn (PublicationFormat $format) => $format->isOffered())) {
            $found['warnings']->add('publicationFormats', __('publication.publish.noFormatAvailable'));
        }

        foreach ($formats->filter(fn (PublicationFormat $format) => $format->isHalfOffered()) as $format) {
            $found['warnings']->add('publicationFormats', __('publication.publish.formatHalfAvailable', ['name' => e((string) $format->name)]));
        }

        return $found;
    }

    private function describe(Publication $publication): BookVersionResource
    {
        return new BookVersionResource($publication->fresh(PublicationResource::relations()));
    }
}
