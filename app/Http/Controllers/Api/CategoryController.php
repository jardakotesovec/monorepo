<?php

namespace App\Http\Controllers\Api;

use App\Actions\Categories\DeleteCategory;
use App\Actions\Categories\SaveCategory;
use App\Http\Requests\SaveCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Models\Journal;
use App\Queries\CategoryList;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** Categories of the journal for articles. A category can have others below it. */
final class CategoryController
{
    /** All categories in alphabetical order. The tree follows from `parentId`. */
    public function index(Journal $journal, CategoryList $categories): AnonymousResourceCollection
    {
        return CategoryResource::collection($this->describe($journal, $categories->all($journal)));
    }

    public function store(SaveCategoryRequest $request, Journal $journal, SaveCategory $save): JsonResponse
    {
        $category = $save->handle($journal->categories()->make()->setRelation('journal', $journal), $request->changes(), $request->editors(), $request->user());

        return $this->show($journal, $category)->response()->setStatusCode(201);
    }

    public function show(Journal $journal, Category $category): CategoryResource
    {
        return new CategoryResource($this->describe($journal, new Collection([$category]))->first());
    }

    public function update(SaveCategoryRequest $request, Journal $journal, Category $category, SaveCategory $save): CategoryResource
    {
        return $this->show($journal, $save->handle($category, $request->changes(), $request->editors(), $request->user()));
    }

    /** With its subcategories. */
    public function destroy(Journal $journal, Category $category, DeleteCategory $delete): Response
    {
        $delete->handle($category);

        return response()->noContent();
    }

    /**
     * Who gets the submissions is for those who can set it.
     *
     * @param  Collection<int, Category>  $categories
     * @return Collection<int, Category>
     */
    private function describe(Journal $journal, Collection $categories): Collection
    {
        if (Gate::allows('manageSettings', $journal)) {
            $categories->load('automaticEditors');
        }

        return $categories->each->setRelation('journal', $journal);
    }
}
