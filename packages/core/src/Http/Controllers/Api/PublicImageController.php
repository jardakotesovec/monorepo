<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Pkp\Core\Files\TextImages;
use Pkp\Core\Http\Requests\PublicImageRequest;

/** Images inside texts, e.g. in an announcement. Everybody can see them. */
final class PublicImageController
{
    /**
     * Send an image (multipart/form-data) for use in a text.
     *
     * The answer has its `url`. It is public and stays, whether the text is saved or not.
     */
    public function __invoke(PublicImageRequest $request, TextImages $images): JsonResponse
    {
        $image = $request->file('file');
        $size = (int) ceil($image->getSize() / 1024);
        $left = $images->spaceLeft($request->user());

        abort_if($size > $left, 413, __('api.publicFiles.413.noDirSpace', ['fileUploadSize' => $size, 'dirSizeLeft' => $left]));

        return response()->json(['data' => ['url' => $images->add($image, $request->user())]], 201);
    }
}
