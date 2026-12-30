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
use Pkp\Core\Models\Context as Server;
use Pkp\Core\Models\Section;

/** The sections of the server, e.g. "Biology" and "Medicine". */
final class SectionController
{
    /** In the order of the server. Those that are closed for submissions are listed for editors only. */
    public function index(Request $request, Server $server): AnonymousResourceCollection
    {
        return SectionResource::collection(
            $this->sections($request, $server)
                ->unless($request->user()->can('useEditorialTools', $server), fn (Builder $query) => $query->active())
                ->orderBy('seq')->orderBy('section_id')
                ->get()->each->setRelation('context', $server),
        );
    }

    /** The new section comes last. */
    public function store(SaveSectionRequest $request, Server $server, SaveSection $save): JsonResponse
    {
        $section = $server->sections()->make([
            'is_inactive' => false,
            'editor_restricted' => false,
            'meta_indexed' => true,
            'abstracts_not_required' => false,
            'hide_title' => false,
            'hide_author' => false,
            'seq' => 1 + (int) $server->sections()->max('seq'),
        ])->setRelation('context', $server);

        return $this->describe($save->handle($section, $request->changes(), $request->editors()))->response()->setStatusCode(201);
    }

    public function show(Request $request, Server $server, Section $section): SectionResource
    {
        return new SectionResource($this->sections($request, $server)->findOrFail($section->id)->setRelation('context', $server));
    }

    public function update(SaveSectionRequest $request, Server $server, Section $section, SaveSection $save): SectionResource
    {
        return $this->describe($save->handle($section, $request->changes(), $request->editors()));
    }

    /** Only while nothing was submitted to it. */
    public function destroy(Server $server, Section $section, DeleteSection $delete): Response
    {
        $delete->handle($section);

        return response()->noContent();
    }

    /** Those that are not named come after the others. */
    public function order(OrderRequest $request, Server $server, SaveOrder $save): Response
    {
        $save->handle($server->sections()->orderBy('seq')->orderBy('section_id'), $request->ids());

        return response()->noContent();
    }

    /** @return Builder<Section> */
    private function sections(Request $request, Server $server): Builder
    {
        return $server->sections()->getQuery()->when(
            $request->user()->can('manageSettings', $server),
            fn (Builder $query) => $query->with('automaticEditors'),
        );
    }

    private function describe(Section $section): SectionResource
    {
        return new SectionResource($section->load('automaticEditors'));
    }
}
