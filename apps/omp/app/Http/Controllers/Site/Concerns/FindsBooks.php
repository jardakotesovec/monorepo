<?php

namespace App\Http\Controllers\Site\Concerns;

use Illuminate\Http\Request;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Publication;
use Pkp\Core\Queries\Works;

/** From the address to the book, with 404 for what this reader may not know of. */
trait FindsBooks
{
    /**
     * The version in the address, or the current one.
     *
     * @param  bool  $mayHaveKey  whoever calls it asks abortUnlessVisible() where there is no key
     */
    private function findBook(Request $request, Press $press, bool $mayHaveKey = false): Publication
    {
        $version = $request->route('publication');
        $publication = app(Works::class)->find($press, $request->route('address'), $version === null ? null : (int) $version) ?? abort(404);

        if (! $mayHaveKey) {
            $this->abortUnlessVisible($request, $publication);
        }

        return $publication;
    }

    private function abortUnlessVisible(Request $request, Publication $publication): void
    {
        abort_unless($publication->isPublished() || $request->user()?->can('preview', $publication), 404);
    }
}
