<?php

namespace App\Http\Controllers\Api;

use App\Catalog\CatalogEntry;
use App\Catalog\Shelf;
use App\Http\Requests\ListCatalogRequest;
use App\Http\Requests\OrderCatalogRequest;
use App\Http\Requests\UpdateCatalogEntryRequest;
use App\Http\Resources\CatalogEntryResource;
use App\Queries\Books;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Submission;
use Pkp\Core\Search\SubmissionFinder;

/** The books that are online, and what the editors choose for each page of the catalog: that of all books, of a series or of a category. */
final readonly class CatalogController
{
    public function __construct(private Books $books) {}

    /** As on that page: the featured ones first, then in the order of the page. */
    public function index(ListCatalogRequest $request, Press $press, SubmissionFinder $finder): AnonymousResourceCollection
    {
        $place = $request->place();
        $books = $this->books->of($place)
            ->when($request->boolean('isFeatured'), fn (Builder $books) => $books->whereIn('publications.submission_id', new Shelf($place)->featured()))
            ->when($request->validated('search'), fn (Builder $books, string $search) => $books->whereIn(
                'publications.submission_id',
                $finder->matching(Submission::query(), $press, $request->user(), $search)->select('submissions.submission_id'),
            ))
            ->paginate($request->perPage());

        return CatalogEntryResource::collection($books->setCollection(CatalogEntry::on($place, $books->getCollection())));
    }

    public function update(UpdateCatalogEntryRequest $request, Press $press, Submission $submission): CatalogEntryResource
    {
        $place = $request->place();
        $shelf = new Shelf($place);
        $book = $this->books->of($place)->where('publications.submission_id', $submission->id)->firstOrFail();

        DB::transaction(function () use ($request, $shelf, $submission) {
            $request->has('isFeatured') && $shelf->feature($submission->id, $request->boolean('isFeatured'));
            $request->has('isNewRelease') && $shelf->release($submission->id, $request->boolean('isNewRelease'));
        });

        return new CatalogEntryResource(CatalogEntry::on($place, collect([$book]))->sole());
    }

    /** Of the featured books. Those that are not named come after the others. */
    public function order(OrderCatalogRequest $request, Press $press): Response
    {
        new Shelf($request->place())->order($request->validated('submissionIds'));

        return response()->noContent();
    }
}
