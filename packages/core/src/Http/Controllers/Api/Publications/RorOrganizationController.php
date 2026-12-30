<?php

namespace Pkp\Core\Http\Controllers\Api\Publications;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;
use Pkp\Core\Http\Requests\Publications\ListRorOrganizationsRequest;
use Pkp\Core\Http\Requests\Publications\StoreRorOrganizationRequest;
use Pkp\Core\Http\Resources\Publications\RorOrganizationResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\RorOrganization;
use Pkp\Core\Publications\RorRegistry;

/** The organisations of the Research Organization Registry that are known here. */
final class RorOrganizationController
{
    public function index(ListRorOrganizationsRequest $request, Context $context): AnonymousResourceCollection
    {
        return RorOrganizationResource::collection(RorOrganization::query()->active()
            ->when($request->validated('search'), fn ($query, string $search) => $query->search($search))
            ->orderBy('ror_id')
            ->paginate($request->perPage()));
    }

    /** Make an organisation known that somebody has found on ror.org. */
    public function store(StoreRorOrganizationRequest $request, Context $context, RorRegistry $registry): RorOrganizationResource
    {
        $organization = $registry->get($request->validated('ror'))
            ?? throw ValidationException::withMessages(['ror' => __('api.rors.404.rorNotFound')]);

        return new RorOrganizationResource($organization);
    }
}
