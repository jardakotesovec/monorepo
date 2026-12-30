<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Actions\Identifiers\ClearIdentifiers;
use Pkp\Core\Actions\Identifiers\SetIdentifier;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Extensions\Contracts\PublicIdentifier;
use Pkp\Core\Http\Requests\SetIdentifierRequest;
use Pkp\Core\Http\Resources\IdentifierResource;
use Pkp\Core\Identifiers\CannotMakeIdentifier;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Identifiers\IdentifiedKinds;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;

/** Public identifiers beside the DOI, such as URNs. Plugins say which there are. */
final readonly class IdentifierController
{
    public function __construct(private PublicIdentifiers $identifiers, private ApplicationDefinition $application) {}

    /** Which ones the context uses. */
    public function index(Context $context): JsonResponse
    {
        return response()->json(['data' => array_map(fn (PublicIdentifier $identifier) => [
            'name' => $identifier->name(),
            'title' => $identifier->title(),
            /** @var list<string> */
            'kinds' => array_map(fn (string $kind) => IdentifiedKind::named($kind, $context)->path, $identifier->kinds($context)),
            'isManual' => $identifier->isManual($context),
        ], $this->identifiers->all())]);
    }

    /** What an item has, and what it could get. */
    public function show(Context $context, string $identifiedKind, int $identifiedItem): AnonymousResourceCollection
    {
        $item = $this->find($context, $identifiedKind, $identifiedItem);
        $version = $this->versionOf($item);
        Gate::authorize($version === null ? 'view' : 'viewDetails', $version ?? $item);

        return IdentifierResource::collection(array_map(
            fn (PublicIdentifier $identifier) => new IdentifierResource($identifier, $item, $context, $this->mayChange($item)),
            $this->identifiers->for(IdentifiedKind::of($item, $context)->name, $context),
        ));
    }

    /** Type it in, or take it away with null. */
    public function update(SetIdentifierRequest $request, Context $context, string $identifiedKind, int $identifiedItem, string $identifier, SetIdentifier $set): IdentifierResource
    {
        $item = $this->findToChange($context, $identifiedKind, $identifiedItem);
        $set->handle($request->identifier(), $item, $context, $request->validated('value'), $request->user());

        return new IdentifierResource($request->identifier(), $item, $context, true);
    }

    /** As the settings of the context make it. */
    public function assign(Request $request, Context $context, string $identifiedKind, int $identifiedItem, string $identifier, SetIdentifier $set): IdentifierResource
    {
        $item = $this->findToChange($context, $identifiedKind, $identifiedItem);
        $identifier = $this->identifiers->find($identifier) ?? abort(404);

        try {
            $set->assign($identifier, $item, $context, $request->user());
        } catch (CannotMakeIdentifier $exception) {
            throw new StateConflict('identifier_incomplete', $exception->getMessage());
        }

        return new IdentifierResource($identifier, $item, $context, true);
    }

    /** What was typed in, with a check digit or whatever else belongs to it. Nothing is stored. */
    public function complete(Request $request, Context $context, string $identifier): JsonResponse
    {
        ['value' => $value] = $request->validate(['value' => ['required', 'string', 'max:255']]);
        $identifier = $this->identifiers->find($identifier) ?? abort(404);

        try {
            return response()->json(['data' => ['value' => $identifier->complete($value, $context)]]);
        } catch (CannotMakeIdentifier $exception) {
            throw new StateConflict('identifier_incomplete', $exception->getMessage());
        }
    }

    /** Take it away from everything, after the settings have changed. */
    public function clear(Context $context, string $identifier, ClearIdentifiers $clear): Response
    {
        $clear->ofContext($this->identifiers->find($identifier) ?? abort(404), $context);

        return response()->noContent();
    }

    private function find(Context $context, string $path, int $id): Model
    {
        $kind = array_find(app(IdentifiedKinds::class)->in($context), fn (IdentifiedKind $kind) => $kind->path === $path) ?? abort(404);

        return $kind->items->findOrFail($id);
    }

    private function findToChange(Context $context, string $path, int $id): Model
    {
        $item = $this->find($context, $path, $id);
        abort_unless($this->mayChange($item), 403);

        return $item;
    }

    private function mayChange(Model $item): bool
    {
        $version = $this->versionOf($item);

        return match (true) {
            $version === null => Gate::allows('update', $item),
            $item instanceof ($this->application->representation()) => Gate::allows('manageGalleys', $version),
            default => Gate::allows('manage', $version),
        };
    }

    /** The version whose rules count for it. Files have rules of their own, and so has what belongs to no version. */
    private function versionOf(Model $item): ?Publication
    {
        return $item instanceof SubmissionFile ? null : IdentifiedKind::versionOf($item);
    }
}
