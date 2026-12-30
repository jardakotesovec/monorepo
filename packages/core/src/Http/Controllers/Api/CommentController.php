<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Pkp\Core\Actions\Comments\ModerateComment;
use Pkp\Core\Http\Requests\ListCommentsRequest;
use Pkp\Core\Http\Resources\ModeratedCommentResource;
use Pkp\Core\Http\Resources\UserCommentReportResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserComment;
use Pkp\Core\Models\UserCommentReport;

/** Comments for moderators. */
final readonly class CommentController
{
    private const array SHOWN = ['user', 'publication.contributors'];

    public function __construct(private ModerateComment $moderate) {}

    public function index(ListCommentsRequest $request, Context $context): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $comments = $context->userComments()
            ->when(isset($filters['isApproved']), fn ($query) => $query->where('is_approved', $request->boolean('isApproved')))
            ->when(isset($filters['isReported']), fn ($query) => $query->has('reports', $request->boolean('isReported') ? '>=' : '<'))
            ->when($filters['userIds'] ?? null, fn ($query, $ids) => $query->whereIn('user_id', $ids))
            ->when($filters['publicationIds'] ?? null, fn ($query, $ids) => $query->whereIn('publication_id', $ids))
            ->with(self::SHOWN)->withCount('reports')
            ->latest()->latest('user_comment_id')
            ->paginate($request->perPage());
        $this->loadModerators($comments->getCollection())->each->setRelation('context', $context);

        return ModeratedCommentResource::collection($comments);
    }

    public function show(Context $context, UserComment $userComment): ModeratedCommentResource
    {
        $this->loadModerators(collect([$userComment->load(self::SHOWN)->loadCount('reports')]));

        return new ModeratedCommentResource($userComment);
    }

    public function approve(Request $request, Context $context, UserComment $userComment): ModeratedCommentResource
    {
        $this->moderate->approve($userComment, $request->user());

        return $this->show($context, $userComment);
    }

    public function hide(Request $request, Context $context, UserComment $userComment): ModeratedCommentResource
    {
        $this->moderate->hide($userComment, $request->user());

        return $this->show($context, $userComment);
    }

    public function destroy(Context $context, UserComment $userComment): Response
    {
        $this->moderate->delete($userComment);

        return response()->noContent();
    }

    public function reports(Context $context, UserComment $userComment): AnonymousResourceCollection
    {
        return UserCommentReportResource::collection($userComment->reports()->with('user')->latest()->latest('user_comment_report_id')->get());
    }

    public function dismissReport(Context $context, UserComment $userComment, UserCommentReport $report): Response
    {
        $this->moderate->dismiss(collect([$report]));

        return response()->noContent();
    }

    public function dismissReports(Context $context, UserComment $userComment): Response
    {
        $this->moderate->dismiss($userComment->reports()->get());

        return response()->noContent();
    }

    /**
     * Who decided is a setting, which a relation cannot use. The account may be gone.
     *
     * @param  Collection<int, UserComment>  $comments
     * @return Collection<int, UserComment>
     */
    private function loadModerators(Collection $comments): Collection
    {
        $moderators = User::query()->findMany($comments->pluck('approved_by_user_id')->filter()->unique());

        return $comments->each(fn (UserComment $comment) => $comment->setRelation('moderator', $moderators->find($comment->approved_by_user_id)));
    }
}
