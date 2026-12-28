<?php

namespace App\Http\Controllers\Api;

use App\Actions\Accounts\StopImpersonation;
use App\Http\Resources\MeResource;
use App\Models\Journal;
use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Who is signed in, and what this user can do and see here. */
final class MeController
{
    /**
     * The signed-in user in this journal, or in the administration of the site: who they are and what they may do.
     *
     * The editorial interface asks for this when it starts.
     */
    public function show(Request $request, Journal|Site $owner): MeResource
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
