<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Actions\Dois\ChangeDois;
use Pkp\Core\Actions\Dois\DepositDois;
use Pkp\Core\Actions\Dois\SetDoi;
use Pkp\Core\Dois\DoiEntry;
use Pkp\Core\Dois\DoiInventory;
use Pkp\Core\Dois\DoiItems;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Dois\RegistrationAgencies;
use Pkp\Core\Enums\DoiAction;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Extensions\Contracts\DoiRegistrationAgency;
use Pkp\Core\Http\Requests\DoiSubjectsRequest;
use Pkp\Core\Http\Requests\ListDoisRequest;
use Pkp\Core\Http\Requests\SetDoiRequest;
use Pkp\Core\Http\Resources\DoiEntryResource;
use Pkp\Core\Http\Resources\SubmissionDoisResource;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Jobs\DepositAllDois;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Submission;
use Pkp\Core\Queries\DoiList;
use Symfony\Component\HttpFoundation\HeaderUtils;

/** DOIs of the works and what belongs to them: giving them, and telling the registration agency about them. */
final readonly class DoiController
{
    /** What the context uses DOIs for, and where they are registered. */
    public function show(Context $context, RegistrationAgencies $agencies): JsonResponse
    {
        $settings = new DoiSettings($context);
        $chosen = $agencies->chosen($context);
        $problems = $chosen?->problems($context) ?? [];
        $isConfigured = $chosen !== null && $problems === [];
        $describe = fn (DoiRegistrationAgency $agency) => ['name' => $agency->name(), 'title' => $agency->title(), 'types' => $agency->types()];

        return response()->json(['data' => [
            'isEnabled' => $settings->types !== [],
            /** @var list<string> */
            'types' => array_keys($settings->types),
            'prefix' => $settings->prefix,
            /** @var bool */
            'hasDoiPerVersion' => $settings->versioned,
            'registrationAgency' => $chosen ? [...$describe($chosen), 'isConfigured' => $isConfigured, 'problems' => $problems] : null,
            'registrationAgencies' => array_map($describe, $agencies->all($context)),
            'can' => [
                'assign' => $settings->prefix !== null && ! $settings->isManual(),
                'deposit' => $isConfigured,
            ],
        ]]);
    }

    /** Submissions with everything in them that has a DOI or can get one, the newest first. */
    public function submissions(ListDoisRequest $request, Context $context, AccessResolver $resolver): AnonymousResourceCollection
    {
        $settings = new DoiSettings($context);
        $inventory = new DoiInventory($settings);
        $submissions = new DoiList($settings, $request->filter(), $request->validated('search'), $request->validated())
            ->submissions($request->user(), $request->perPage());
        $resolver->preload($request->user(), $submissions->items());

        return SubmissionDoisResource::collection($submissions->through(
            fn (Submission $submission) => new SubmissionDoisResource($submission, $inventory),
        ));
    }

    /** Type in a DOI, or remove it with null. Versions that share it change with it. */
    public function update(SetDoiRequest $request, Context $context, string $doiType, int $doiItem, SetDoi $set): DoiEntryResource
    {
        $entry = $this->find($context, $doiType, $doiItem);
        $entry->item->setRelation('doi', $set->handle($entry, new DoiSettings($context)->ensureEnabled(), $request->validated('doi'), $request->user()));

        return new DoiEntryResource($entry);
    }

    /** The same for many. What cannot be done is in `failed`, the rest is done all the same. */
    public function change(DoiSubjectsRequest $request, Context $context, DoiAction $doiAction, ChangeDois $change): JsonResponse
    {
        $result = $change->handle($context, $request->subjects(), $doiAction, $request->user());

        return response()->json(['data' => ['processed' => $result->processed, 'failed' => $result->failed]]);
    }

    /** The file that would go to the registration agency. */
    public function export(DoiSubjectsRequest $request, Context $context, DepositDois $deposit, RegistrationAgencies $agencies): Response
    {
        $file = $agencies->ofOrFail($context)->export(
            $request->subjects()->map(fn (Model $subject) => $deposit->prepare($context, $subject, again: true))->values()->all(),
        );

        return new Response($file->content, 200, [
            'Content-Type' => $file->type,
            'Content-Disposition' => HeaderUtils::makeDisposition('attachment', $file->name, Str::ascii($file->name)),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Everything that the agency does not know, or not in its present form. Goes on after the answer. */
    public function depositAll(Context $context, RegistrationAgencies $agencies): Response
    {
        new DoiSettings($context)->ensureEnabled();
        $agencies->ofOrFail($context);
        DepositAllDois::dispatch($context->id);

        return response()->noContent(202);
    }

    /** Something that is in the list of DOIs. */
    private function find(Context $context, string $type, int $id): DoiEntry
    {
        $types = DoiSettings::possibleTypes();
        abort_unless(array_key_exists($type, $types), 404);
        $item = IdentifiedKind::named($type, $context)->items->findOrFail($id);

        $subjects = $types[$type] === null
            ? collect([$item])
            : $context->submissions()->whereHas($types[$type], fn (Builder $items) => $items->whereKey($id))->with(DoiInventory::relations())->get()->toBase()->flatMap->publications;

        // A list leaves out what readers cannot see, such as a review that is not public.
        return $subjects->flatMap(app(DoiItems::class)->of(...))->first(fn (DoiEntry $entry) => $entry->type === $type && $entry->item->is($item))
            ?? throw new StateConflict('not_public', __('api.dois.409.notPublic'));
    }
}
