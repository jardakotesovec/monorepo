<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Accounts\StopImpersonation;
use Pkp\Core\Http\Resources\MeResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;

/** Who is signed in, and what this user can do and see here. */
final class MeController
{
    /**
     * The signed-in user in this context, or in the administration of the site: who they are and what they may do.
     *
     * The editorial interface asks for this when it starts.
     */
    public function show(Request $request, Context|Site $owner): MeResource
    {
        return new MeResource($request->user());
    }

    /** Go back to the own account after working as another user. */
    public function stopImpersonation(Request $request, StopImpersonation $stop): Response
    {
        $stop->handle($request->user());

        return response()->noContent();
    }
}
