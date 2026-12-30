<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Actions\Categories\DeleteCategory;
use Pkp\Core\Actions\Categories\SaveCategory;
use Pkp\Core\Http\Requests\SaveCategoryRequest;
use Pkp\Core\Http\Resources\CategoryResource;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context;
use Pkp\Core\Queries\CategoryList;

/** Categories of the context for its works. A category can have others below it. */
final class CategoryController
{
    /** All categories in alphabetical order. The tree follows from `parentId`. */
    public function index(Context $context, CategoryList $categories): AnonymousResourceCollection
    {
        return CategoryResource::collection($this->describe($context, $categories->all($context)));
    }

    public function store(SaveCategoryRequest $request, Context $context, SaveCategory $save): JsonResponse
    {
        $category = $save->handle($context->categories()->make()->setRelation('context', $context), $request->changes(), $request->editors(), $request->user());

        return $this->show($context, $category)->response()->setStatusCode(201);
    }

    public function show(Context $context, Category $category): CategoryResource
    {
        return new CategoryResource($this->describe($context, new Collection([$category]))->first());
    }

    public function update(SaveCategoryRequest $request, Context $context, Category $category, SaveCategory $save): CategoryResource
    {
        return $this->show($context, $save->handle($category, $request->changes(), $request->editors(), $request->user()));
    }

    /** With its subcategories. */
    public function destroy(Context $context, Category $category, DeleteCategory $delete): Response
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
    private function describe(Context $context, Collection $categories): Collection
    {
        if (Gate::allows('manageSettings', $context)) {
            $categories->load('automaticEditors');
        }

        return $categories->each->setRelation('context', $context);
    }
}
