<?php

namespace App\Http\Controllers\Site;

use App\Enums\PreservationNetwork;
use App\Models\Issue;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Website\Head;

/**
 * Where the programs of the preservation networks begin: a list of the issues
 * of one year, and the permission to copy them. In English everywhere, because
 * the programs read it.
 */
final readonly class ManifestController
{
    public function context(Request $request, Journal $journal, PreservationNetwork $network): View|RedirectResponse
    {
        if (! $network->has($journal)) {
            return redirect()->to(url($journal->path));
        }

        /** @var list<int> $years the last one first */
        $years = $journal->issues()->published()->whereNotNull('year')->distinct()->orderByDesc('year')->pluck('year')->all();
        $position = max(0, (int) array_search($request->integer('year'), $years, true));
        $year = $years[$position] ?? null;
        $of = fn (?int $year) => $year === null ? null : url("$journal->path/gateway/$network->value")."?year=$year";

        return view('pages.manifest', [
            ...$this->page($network),
            'context' => $journal,
            'year' => $year,
            'newer' => $of($years[$position - 1] ?? null),
            'older' => $of($years[$position + 1] ?? null),
            'issues' => $journal->issues()->published()->when($year !== null, fn ($issues) => $issues->where('year', $year))->ordered()->get()
                ->each(fn (Issue $issue) => $issue->setRelation('context', $journal)),
        ]);
    }

    public function site(PreservationNetwork $network): View
    {
        return view('pages.manifests', [
            ...$this->page($network),
            'contexts' => Journal::query()->where('enabled', true)->orderBy('seq')->get()->filter($network->has(...)),
        ]);
    }

    /** @return array<string, mixed> */
    private function page(PreservationNetwork $network): array
    {
        $title = "{$network->name()} Publisher Manifest";

        return ['head' => Head::page($title), 'title' => $title, 'network' => $network];
    }
}
