<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\SaveCustomBlockRequest;
use App\Http\Resources\CustomBlockResource;
use App\Models\Journal;
use App\Models\Site;
use App\Support\Localized;
use App\Website\Blocks\CustomBlock;
use App\Website\Blocks\CustomBlocks;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** Texts that managers write for the sidebar. A new one is shown when its key is in the setting `sidebar`. */
final readonly class CustomBlockController
{
    public function __construct(private CustomBlocks $blocks) {}

    public function index(Journal|Site $owner): AnonymousResourceCollection
    {
        return CustomBlockResource::collection($this->blocks->of($owner));
    }

    public function store(SaveCustomBlockRequest $request, Journal|Site $owner): JsonResponse
    {
        $empty = new Localized([]);
        $block = $request->applyTo($this->blocks->make($empty, $empty, showTitle: false));
        $this->blocks->save($owner, $block);

        return new CustomBlockResource($block)->response()->setStatusCode(201);
    }

    public function update(SaveCustomBlockRequest $request, Journal|Site $owner, string $customBlock): CustomBlockResource
    {
        $block = $request->applyTo($this->find($owner, $customBlock));
        $this->blocks->save($owner, $block);

        return new CustomBlockResource($block);
    }

    public function destroy(Journal|Site $owner, string $customBlock): Response
    {
        $this->blocks->delete($owner, $this->find($owner, $customBlock));

        return response()->noContent();
    }

    private function find(Journal|Site $owner, string $key): CustomBlock
    {
        return $this->blocks->find($owner, $key) ?? abort(404);
    }
}
