<?php

namespace App\Http\Controllers\Api;

use App\Actions\Identifiers\ClearIdentifiers;
use App\Actions\Identifiers\SetIdentifier;
use App\Enums\IdentifiedKind;
use App\Exceptions\StateConflict;
use App\Extensions\Contracts\PublicIdentifier;
use App\Http\Requests\SetIdentifierRequest;
use App\Http\Resources\IdentifierResource;
use App\Identifiers\CannotMakeIdentifier;
use App\Identifiers\PublicIdentifiers;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\SubmissionFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** Public identifiers beside the DOI, such as URNs. Plugins say which there are. */
final readonly class IdentifierController
{
    public function __construct(private PublicIdentifiers $identifiers) {}

    /** Which ones the journal uses. */
    public function index(Journal $journal): JsonResponse
    {
        return response()->json(['data' => array_map(fn (PublicIdentifier $identifier) => [
            'name' => $identifier->name(),
            'title' => $identifier->title(),
            /** @var list<string> */
            'kinds' => array_column($identifier->kinds($journal), 'value'),
            'isManual' => $identifier->isManual($journal),
        ], $this->identifiers->all())]);
    }

    /** What an item has, and what it could get. */
    public function show(Journal $journal, IdentifiedKind $identifiedKind, int $identifiedItem): AnonymousResourceCollection
    {
        $item = $this->find($journal, $identifiedKind, $identifiedItem);
        Gate::authorize($item instanceof Galley || $item instanceof Publication ? 'viewDetails' : 'view', $item instanceof Galley ? $item->publication : $item);

        return IdentifierResource::collection(array_map(
            fn (PublicIdentifier $identifier) => new IdentifierResource($identifier, $item, $journal, $this->mayChange($item)),
            $this->identifiers->for($identifiedKind, $journal),
        ));
    }

    /** Type it in, or take it away with null. */
    public function update(SetIdentifierRequest $request, Journal $journal, IdentifiedKind $identifiedKind, int $identifiedItem, string $identifier, SetIdentifier $set): IdentifierResource
    {
        $item = $this->findToChange($journal, $identifiedKind, $identifiedItem);
        $set->handle($request->identifier(), $item, $journal, $request->validated('value'), $request->user());

        return new IdentifierResource($request->identifier(), $item, $journal, true);
    }

    /** As the settings of the journal make it. */
    public function assign(Request $request, Journal $journal, IdentifiedKind $identifiedKind, int $identifiedItem, string $identifier, SetIdentifier $set): IdentifierResource
    {
        $item = $this->findToChange($journal, $identifiedKind, $identifiedItem);
        $identifier = $this->identifiers->find($identifier) ?? abort(404);

        try {
            $set->assign($identifier, $item, $journal, $request->user());
        } catch (CannotMakeIdentifier $exception) {
            throw new StateConflict('identifier_incomplete', $exception->getMessage());
        }

        return new IdentifierResource($identifier, $item, $journal, true);
    }

    /** What was typed in, with a check digit or whatever else belongs to it. Nothing is stored. */
    public function complete(Request $request, Journal $journal, string $identifier): JsonResponse
    {
        ['value' => $value] = $request->validate(['value' => ['required', 'string', 'max:255']]);
        $identifier = $this->identifiers->find($identifier) ?? abort(404);

        try {
            return response()->json(['data' => ['value' => $identifier->complete($value, $journal)]]);
        } catch (CannotMakeIdentifier $exception) {
            throw new StateConflict('identifier_incomplete', $exception->getMessage());
        }
    }

    /** Take it away from everything, after the settings have changed. */
    public function clear(Journal $journal, string $identifier, ClearIdentifiers $clear): Response
    {
        $clear->ofJournal($this->identifiers->find($identifier) ?? abort(404), $journal);

        return response()->noContent();
    }

    /** Take it away from the articles of an issue. */
    public function clearIssue(Journal $journal, string $identifier, Issue $issue, ClearIdentifiers $clear): Response
    {
        $clear->ofArticlesIn($this->identifiers->find($identifier) ?? abort(404), $issue);

        return response()->noContent();
    }

    private function find(Journal $journal, IdentifiedKind $kind, int $id): Publication|Galley|SubmissionFile|Issue
    {
        return $kind->in($journal)->findOrFail($id);
    }

    private function findToChange(Journal $journal, IdentifiedKind $kind, int $id): Publication|Galley|SubmissionFile|Issue
    {
        $item = $this->find($journal, $kind, $id);
        abort_unless($this->mayChange($item), 403);

        return $item;
    }

    private function mayChange(Publication|Galley|SubmissionFile|Issue $item): bool
    {
        return match (true) {
            $item instanceof Publication => Gate::allows('manage', $item),
            $item instanceof Galley => Gate::allows('manageGalleys', $item->publication),
            default => Gate::allows('update', $item),
        };
    }
}
