<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\SaveSectionRequest;
use App\Http\Resources\SectionResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Actions\SaveOrder;
use Pkp\Core\Actions\Sections\DeleteSection;
use Pkp\Core\Actions\Sections\SaveSection;
use Pkp\Core\Http\Requests\OrderRequest;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Section;

/** The sections of the journal, e.g. "Articles" and "Reviews". */
final class SectionController
{
    /** In the order of the journal. Those that are closed for submissions are listed for editors only. */
    public function index(Request $request, Journal $journal): AnonymousResourceCollection
    {
        return SectionResource::collection(
            $this->sections($request, $journal)
                ->unless($request->user()->can('useEditorialTools', $journal), fn (Builder $query) => $query->active())
                ->orderBy('seq')->orderBy('section_id')
                ->get()->each->setRelation('context', $journal),
        );
    }

    /** The new section comes last. */
    public function store(SaveSectionRequest $request, Journal $journal, SaveSection $save): JsonResponse
    {
        $section = $journal->sections()->make([
            'is_inactive' => false,
            'editor_restricted' => false,
            'meta_indexed' => true,
            'meta_reviewed' => true,
            'abstracts_not_required' => false,
            'hide_title' => false,
            'hide_author' => false,
            'seq' => 1 + (int) $journal->sections()->max('seq'),
        ])->setRelation('context', $journal);

        return $this->describe($save->handle($section, $request->changes(), $request->editors()))->response()->setStatusCode(201);
    }

    public function show(Request $request, Journal $journal, Section $section): SectionResource
    {
        return new SectionResource($this->sections($request, $journal)->findOrFail($section->id)->setRelation('context', $journal));
    }

    public function update(SaveSectionRequest $request, Journal $journal, Section $section, SaveSection $save): SectionResource
    {
        return $this->describe($save->handle($section, $request->changes(), $request->editors()));
    }

    /** Only while nothing was submitted to it. */
    public function destroy(Journal $journal, Section $section, DeleteSection $delete): Response
    {
        $delete->handle($section);

        return response()->noContent();
    }

    /** Those that are not named come after the others. */
    public function order(OrderRequest $request, Journal $journal, SaveOrder $save): Response
    {
        $save->handle($journal->sections()->orderBy('seq')->orderBy('section_id'), $request->ids());

        return response()->noContent();
    }

    /** @return Builder<Section> */
    private function sections(Request $request, Journal $journal): Builder
    {
        return $journal->sections()->getQuery()->when(
            $request->user()->can('manageSettings', $journal),
            fn (Builder $query) => $query->with('automaticEditors'),
        );
    }

    private function describe(Section $section): SectionResource
    {
        return new SectionResource($section->load('automaticEditors'));
    }
}
