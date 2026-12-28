<?php

namespace App\Http\Controllers\Api;

use App\Actions\Journals\CreateJournal;
use App\Actions\Journals\UpdateJournal;
use App\Actions\SaveOrder;
use App\Exceptions\StateConflict;
use App\Http\Requests\ListJournalsRequest;
use App\Http\Requests\OrderRequest;
use App\Http\Requests\SaveJournalRequest;
use App\Http\Resources\JournalResource;
use App\Jobs\DeleteJournalJob;
use App\Models\Journal;
use App\Queries\JournalList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** The journals of the installation. */
final class JournalController
{
    /** All journals for administrators, for others those in which they have a role. */
    public function index(ListJournalsRequest $request, JournalList $journals): AnonymousResourceCollection
    {
        return JournalResource::collection($journals->for(
            $request->user(),
            $request->validated('search'),
            $request->has('isEnabled') ? $request->boolean('isEnabled') : null,
        )->paginate($request->perPage()));
    }

    /** The journal gets roles, a section, menus and texts, and the signed-in user becomes its manager. */
    public function store(SaveJournalRequest $request, CreateJournal $create): JsonResponse
    {
        $journal = $create->handle($request->changes(), $request->user());

        return new JournalResource($journal)->response()->setStatusCode(201);
    }

    public function show(Journal $journal): JournalResource
    {
        return new JournalResource($journal);
    }

    public function update(SaveJournalRequest $request, Journal $journal, UpdateJournal $update): JournalResource
    {
        $this->ensureNotBeingDeleted($journal);
        $update->handle($journal, $request->changes());

        return new JournalResource($journal);
    }

    /** Takes the journal offline at once and deletes it with everything in it in the background. */
    public function destroy(Journal $journal, UpdateJournal $update): JsonResponse
    {
        $this->ensureNotBeingDeleted($journal);

        DB::transaction(function () use ($journal, $update) {
            $update->handle($journal, ['enabled' => false, 'is_being_deleted' => true]);
            DeleteJournalJob::dispatch($journal)->afterCommit();
        });

        return new JournalResource($journal)->response()->setStatusCode(202);
    }

    /** Those that are not named come after the others. */
    public function order(OrderRequest $request, SaveOrder $save): Response
    {
        $save->handle(Journal::query()->orderBy('seq')->orderBy('journal_id'), $request->ids());

        return response()->noContent();
    }

    private function ensureNotBeingDeleted(Journal $journal): void
    {
        if ($journal->is_being_deleted) {
            throw new StateConflict('journal_is_being_deleted', __('admin.contexts.isBeingDeleted'));
        }
    }
}
