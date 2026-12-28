<?php

namespace App\Http\Controllers\Api;

use App\Actions\Comments\PostComment;
use App\Actions\Comments\ReportComment;
use App\Enums\PublicationStatus;
use App\Http\Requests\PostCommentRequest;
use App\Http\Requests\ReadCommentsRequest;
use App\Http\Requests\ReportCommentRequest;
use App\Http\Resources\UserCommentResource;
use App\Models\Journal;
use App\Models\UserComment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** Comments for readers: they read what is approved, write, and report what does not belong there. */
final class PublicCommentController
{
    public function index(ReadCommentsRequest $request, Journal $journal): AnonymousResourceCollection
    {
        $comments = $journal->userComments()
            ->visibleTo($request->user())
            ->whereHas('publication', fn ($publication) => $publication->where('status', PublicationStatus::Published)
                ->when($request->has('submissionId'), fn ($query) => $query->where('submission_id', $request->integer('submissionId')))
                ->when($request->has('publicationIds'), fn ($query) => $query->whereKey($request->validated('publicationIds'))))
            ->with('user')
            ->latest()->latest('user_comment_id')
            ->paginate($request->perPage());
        $comments->getCollection()->each->setRelation('journal', $journal);

        return UserCommentResource::collection($comments);
    }

    public function store(PostCommentRequest $request, Journal $journal, PostComment $post): JsonResponse
    {
        return new UserCommentResource($post->handle($request->submission(), $request->user(), $request->validated('text')))->response()->setStatusCode(201);
    }

    public function report(ReportCommentRequest $request, Journal $journal, UserComment $userComment, ReportComment $report): Response
    {
        $report->handle($userComment, $request->user(), $request->validated('note'));

        return response()->noContent();
    }
}
