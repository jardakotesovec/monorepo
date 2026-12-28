<?php

namespace App\Http\Controllers\Api\Publications;

use App\Http\Requests\Publications\ListRorOrganizationsRequest;
use App\Http\Requests\Publications\StoreRorOrganizationRequest;
use App\Http\Resources\Publications\RorOrganizationResource;
use App\Models\Journal;
use App\Models\RorOrganization;
use App\Publications\RorRegistry;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

/** The organisations of the Research Organization Registry that are known here. */
final class RorOrganizationController
{
    public function index(ListRorOrganizationsRequest $request, Journal $journal): AnonymousResourceCollection
    {
        return RorOrganizationResource::collection(RorOrganization::query()->active()
            ->when($request->validated('search'), fn ($query, string $search) => $query->search($search))
            ->orderBy('ror_id')
            ->paginate($request->perPage()));
    }

    /** Make an organisation known that somebody has found on ror.org. */
    public function store(StoreRorOrganizationRequest $request, Journal $journal, RorRegistry $registry): RorOrganizationResource
    {
        $organization = $registry->get($request->validated('ror'))
            ?? throw ValidationException::withMessages(['ror' => __('api.rors.404.rorNotFound')]);

        return new RorOrganizationResource($organization);
    }
}
