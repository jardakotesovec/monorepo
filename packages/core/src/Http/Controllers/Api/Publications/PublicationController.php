<?php

namespace Pkp\Core\Http\Controllers\Api\Publications;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Publications\DeletePublication;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/** Deleting a version. To read, change, copy and publish one is the business of each application, in its routes/api/versions.php. */
final class PublicationController
{
    public function destroy(Request $request, Context $context, Submission $submission, Publication $publication, DeletePublication $delete): Response
    {
        $delete->handle($publication, $request->user());

        return response()->noContent();
    }
}
