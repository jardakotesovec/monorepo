<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Http\Requests\SaveCustomBlockRequest;
use Pkp\Core\Http\Resources\CustomBlockResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Support\Localized;
use Pkp\Core\Website\Blocks\CustomBlock;
use Pkp\Core\Website\Blocks\CustomBlocks;

/** Texts that managers write for the sidebar. A new one is shown when its key is in the setting `sidebar`. */
final readonly class CustomBlockController
{
    public function __construct(private CustomBlocks $blocks) {}

    public function index(Context|Site $owner): AnonymousResourceCollection
    {
        return CustomBlockResource::collection($this->blocks->of($owner));
    }

    public function store(SaveCustomBlockRequest $request, Context|Site $owner): JsonResponse
    {
        $empty = new Localized([]);
        $block = $request->applyTo($this->blocks->make($empty, $empty, showTitle: false));
        $this->blocks->save($owner, $block);

        return new CustomBlockResource($block)->response()->setStatusCode(201);
    }

    public function update(SaveCustomBlockRequest $request, Context|Site $owner, string $customBlock): CustomBlockResource
    {
        $block = $request->applyTo($this->find($owner, $customBlock));
        $this->blocks->save($owner, $block);

        return new CustomBlockResource($block);
    }

    public function destroy(Context|Site $owner, string $customBlock): Response
    {
        $this->blocks->delete($owner, $this->find($owner, $customBlock));

        return response()->noContent();
    }

    private function find(Context|Site $owner, string $key): CustomBlock
    {
        return $this->blocks->find($owner, $key) ?? abort(404);
    }
}
