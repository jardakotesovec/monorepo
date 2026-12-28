<?php

namespace App\Http\Controllers\Api;

use App\Access\AccessResolver;
use App\Actions\Dois\ChangeDois;
use App\Actions\Dois\DepositDois;
use App\Actions\Dois\SetDoi;
use App\Dois\CitableReviews;
use App\Dois\DoiEntry;
use App\Dois\DoiInventory;
use App\Dois\DoiSettings;
use App\Dois\RegistrationAgencies;
use App\Enums\DoiAction;
use App\Enums\DoiType;
use App\Exceptions\StateConflict;
use App\Extensions\Contracts\DoiRegistrationAgency;
use App\Http\Requests\DoiSubjectsRequest;
use App\Http\Requests\ListDoisRequest;
use App\Http\Requests\SetDoiRequest;
use App\Http\Resources\DoiEntryResource;
use App\Http\Resources\IssueDoisResource;
use App\Http\Resources\SubmissionDoisResource;
use App\Jobs\DepositAllDois;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;

/** The DOIs of articles and issues: giving them, and telling the registration agency about them. */
final readonly class DoiController
{
    /** What the journal uses DOIs for, and where they are registered. */
    public function show(Journal $journal, RegistrationAgencies $agencies): JsonResponse
    {
        $settings = new DoiSettings($journal);
        $chosen = $agencies->chosen($journal);
        $problems = $chosen?->problems($journal) ?? [];
        $isConfigured = $chosen !== null && $problems === [];
        $describe = fn (DoiRegistrationAgency $agency) => [
            'name' => $agency->name(),
            'title' => $agency->title(),
            /** @var list<string> */
            'types' => array_column($agency->types(), 'value'),
        ];

        return response()->json(['data' => [
            'isEnabled' => $settings->types !== [],
            /** @var list<string> */
            'types' => array_column($settings->types, 'value'),
            'prefix' => $settings->prefix,
            /** @var bool */
            'hasDoiPerVersion' => $settings->versioned,
            'registrationAgency' => $chosen ? [...$describe($chosen), 'isConfigured' => $isConfigured, 'problems' => $problems] : null,
            'registrationAgencies' => array_map($describe, $agencies->all($journal)),
            'can' => [
                'assign' => $settings->prefix !== null && ! $settings->isManual(),
                'deposit' => $isConfigured,
            ],
        ]]);
    }

    /** Submissions with everything in them that has a DOI or can get one, the newest first. */
    public function submissions(ListDoisRequest $request, Journal $journal, AccessResolver $resolver): AnonymousResourceCollection
    {
        $inventory = new DoiInventory(new DoiSettings($journal));
        $submissions = $request->list($journal)->submissions($request->user(), $request->perPage());
        $resolver->preload($request->user(), $submissions->items());

        return SubmissionDoisResource::collection($submissions->through(
            fn (Submission $submission) => new SubmissionDoisResource($submission, $inventory),
        ));
    }

    public function issues(ListDoisRequest $request, Journal $journal): AnonymousResourceCollection
    {
        $inventory = new DoiInventory(new DoiSettings($journal));

        return IssueDoisResource::collection($request->list($journal)->issues($request->perPage())->through(
            fn (Issue $issue) => new IssueDoisResource($issue, $inventory),
        ));
    }

    /** Type in a DOI, or remove it with null. Versions that share it change with it. */
    public function update(SetDoiRequest $request, Journal $journal, DoiType $doiType, int $doiItem, SetDoi $set): DoiEntryResource
    {
        $item = $this->find($journal, $doiType, $doiItem);
        $item->setRelation('doi', $set->handle($item, new DoiSettings($journal)->ensureEnabled(), $request->validated('doi'), $request->user()));
        $isPublished = match (true) {
            $item instanceof Publication => $item->isPublished(),
            $item instanceof Galley => $item->publication->isPublished(),
            $item instanceof Issue => $item->published,
            default => $item->reviewRound?->publication?->isPublished() ?? false,
        };

        return new DoiEntryResource(DoiEntry::of($item, $isPublished));
    }

    /** The same for many. What cannot be done is in `failed`, the rest is done all the same. */
    public function change(DoiSubjectsRequest $request, Journal $journal, DoiAction $doiAction, ChangeDois $change): JsonResponse
    {
        $result = $change->handle($journal, $request->subjects(), $doiAction, $request->user());

        return response()->json(['data' => ['processed' => $result->processed, 'failed' => $result->failed]]);
    }

    /** The file that would go to the registration agency. */
    public function export(DoiSubjectsRequest $request, Journal $journal, DepositDois $deposit, RegistrationAgencies $agencies): Response
    {
        $file = $agencies->ofOrFail($journal)->export(
            $request->subjects()->map(fn (Submission|Issue $subject) => $deposit->prepare($journal, $subject, again: true))->values()->all(),
        );

        return new Response($file->content, 200, [
            'Content-Type' => $file->type,
            'Content-Disposition' => HeaderUtils::makeDisposition('attachment', $file->name, Str::ascii($file->name)),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Everything that the agency does not know, or not in its present form. Goes on after the answer. */
    public function depositAll(Journal $journal, RegistrationAgencies $agencies): Response
    {
        new DoiSettings($journal)->ensureEnabled();
        $agencies->ofOrFail($journal);
        DepositAllDois::dispatch($journal->id);

        return response()->noContent(202);
    }

    private function find(Journal $journal, DoiType $type, int $id): Publication|Galley|Issue|ReviewAssignment
    {
        $ofJournal = fn (Builder $submissions) => $submissions->where('context_id', $journal->id);

        return match ($type) {
            DoiType::Publication => Publication::query()->whereHas('submission', $ofJournal)->findOrFail($id),
            DoiType::Galley => Galley::query()->with('publication')->whereHas('publication.submission', $ofJournal)->findOrFail($id),
            DoiType::Issue => Issue::query()->where('journal_id', $journal->id)->findOrFail($id),
            DoiType::Review => $this->citable(ReviewAssignment::query()->with('reviewRound.publication')->whereHas('submission', $ofJournal)->findOrFail($id)),
        };
    }

    private function citable(ReviewAssignment $review): ReviewAssignment
    {
        return CitableReviews::includes($review)
            ? $review
            : throw new StateConflict('review_not_public', __('api.dois.reviews.422.cannotAssignDoi'));
    }
}
