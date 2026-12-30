<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Comments\PostComment;
use Pkp\Core\Actions\Comments\ReportComment;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Http\Requests\PostCommentRequest;
use Pkp\Core\Http\Requests\ReadCommentsRequest;
use Pkp\Core\Http\Requests\ReportCommentRequest;
use Pkp\Core\Http\Resources\UserCommentResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\UserComment;

/** Comments for readers: they read what is approved, write, and report what does not belong there. */
final class PublicCommentController
{
    public function index(ReadCommentsRequest $request, Context $context): AnonymousResourceCollection
    {
        $comments = $context->userComments()
            ->visibleTo($request->user())
            ->whereHas('publication', fn ($publication) => $publication->where('status', PublicationStatus::Published)
                ->when($request->has('submissionId'), fn ($query) => $query->where('submission_id', $request->integer('submissionId')))
                ->when($request->has('publicationIds'), fn ($query) => $query->whereKey($request->validated('publicationIds'))))
            ->with('user')
            ->latest()->latest('user_comment_id')
            ->paginate($request->perPage());
        $comments->getCollection()->each->setRelation('context', $context);

        return UserCommentResource::collection($comments);
    }

    public function store(PostCommentRequest $request, Context $context, PostComment $post): JsonResponse
    {
        return new UserCommentResource($post->handle($request->submission(), $request->user(), $request->validated('text')))->response()->setStatusCode(201);
    }

    public function report(ReportCommentRequest $request, Context $context, UserComment $userComment, ReportComment $report): Response
    {
        $report->handle($userComment, $request->user(), $request->validated('note'));

        return response()->noContent();
    }
}
