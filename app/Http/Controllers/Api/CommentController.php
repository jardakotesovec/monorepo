<?php

namespace App\Http\Controllers\Api;

use App\Actions\Comments\ModerateComment;
use App\Http\Requests\ListCommentsRequest;
use App\Http\Resources\ModeratedCommentResource;
use App\Http\Resources\UserCommentReportResource;
use App\Models\Journal;
use App\Models\User;
use App\Models\UserComment;
use App\Models\UserCommentReport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

/** Comments for moderators. */
final readonly class CommentController
{
    private const array SHOWN = ['user', 'publication.contributors'];

    public function __construct(private ModerateComment $moderate) {}

    public function index(ListCommentsRequest $request, Journal $journal): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $comments = $journal->userComments()
            ->when(isset($filters['isApproved']), fn ($query) => $query->where('is_approved', $request->boolean('isApproved')))
            ->when(isset($filters['isReported']), fn ($query) => $query->has('reports', $request->boolean('isReported') ? '>=' : '<'))
            ->when($filters['userIds'] ?? null, fn ($query, $ids) => $query->whereIn('user_id', $ids))
            ->when($filters['publicationIds'] ?? null, fn ($query, $ids) => $query->whereIn('publication_id', $ids))
            ->with(self::SHOWN)->withCount('reports')
            ->latest()->latest('user_comment_id')
            ->paginate($request->perPage());
        $this->loadModerators($comments->getCollection())->each->setRelation('journal', $journal);

        return ModeratedCommentResource::collection($comments);
    }

    public function show(Journal $journal, UserComment $userComment): ModeratedCommentResource
    {
        $this->loadModerators(collect([$userComment->load(self::SHOWN)->loadCount('reports')]));

        return new ModeratedCommentResource($userComment);
    }

    public function approve(Request $request, Journal $journal, UserComment $userComment): ModeratedCommentResource
    {
        $this->moderate->approve($userComment, $request->user());

        return $this->show($journal, $userComment);
    }

    public function hide(Request $request, Journal $journal, UserComment $userComment): ModeratedCommentResource
    {
        $this->moderate->hide($userComment, $request->user());

        return $this->show($journal, $userComment);
    }

    public function destroy(Journal $journal, UserComment $userComment): Response
    {
        $this->moderate->delete($userComment);

        return response()->noContent();
    }

    public function reports(Journal $journal, UserComment $userComment): AnonymousResourceCollection
    {
        return UserCommentReportResource::collection($userComment->reports()->with('user')->latest()->latest('user_comment_report_id')->get());
    }

    public function dismissReport(Journal $journal, UserComment $userComment, UserCommentReport $report): Response
    {
        $this->moderate->dismiss(collect([$report]));

        return response()->noContent();
    }

    public function dismissReports(Journal $journal, UserComment $userComment): Response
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
