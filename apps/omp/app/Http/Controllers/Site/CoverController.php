<?php

namespace App\Http\Controllers\Site;

use App\Catalog\Covers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Models\Context as Press;

/** Where the pictures of series and categories were in version 3. The query has the id: ?type=series&id=7 */
final readonly class CoverController
{
    public function __construct(private Covers $covers) {}

    public function full(Request $request, Press $press): RedirectResponse
    {
        return $this->lead($request, $press, $this->covers->full(...));
    }

    public function thumbnail(Request $request, Press $press): RedirectResponse
    {
        return $this->lead($request, $press, $this->covers->small(...));
    }

    /** Not for ever: the picture can be replaced. */
    private function lead(Request $request, Press $press, callable $describe): RedirectResponse
    {
        $all = match ($request->query('type')) {
            'series' => $press->sections(),
            'category' => $press->categories(),
            default => abort(404),
        };
        $picture = $describe($press, $all->findOrFail($request->integer('id')));

        return redirect()->away($picture['url'] ?? abort(404));
    }
}
