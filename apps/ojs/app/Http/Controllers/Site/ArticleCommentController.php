<?php

namespace App\Http\Controllers\Site;

use App\Queries\Articles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Actions\Comments\ModerateComment;
use Pkp\Core\Actions\Comments\PostComment;
use Pkp\Core\Actions\Comments\ReportComment;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Http\Requests\ReportCommentRequest;
use Pkp\Core\Http\Requests\WriteCommentRequest;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\UserComment;

/** The forms below an article, for readers who are signed in. */
final readonly class ArticleCommentController
{
    public function __construct(private Articles $articles) {}

    public function store(WriteCommentRequest $request, Journal $journal, string $address, PostComment $post): RedirectResponse
    {
        Gate::authorize('create', [UserComment::class, $journal]);
        $article = $this->find($journal, $address);
        $comment = $post->handle($article->submission, $request->user(), $request->html());

        return $this->back($article, "comment-$comment->id")->with('status', __('userComment.awaitingApprovalNotice'));
    }

    public function report(ReportCommentRequest $request, Journal $journal, string $address, int $userComment, ReportComment $report): RedirectResponse
    {
        $article = $this->find($journal, $address);
        $comment = $this->findComment($article, $userComment);
        Gate::authorize('report', $comment);

        try {
            $report->handle($comment, $request->user(), $request->string('note')->value());
        } catch (StateConflict $conflict) {
            return $this->back($article, "comment-$comment->id")->with('error', $conflict->getMessage());
        }

        return $this->back($article, "comment-$comment->id")->with('status', __('userComment.reportSubmitted'));
    }

    public function destroy(Request $request, Journal $journal, string $address, int $userComment, ModerateComment $moderate): RedirectResponse
    {
        $article = $this->find($journal, $address);
        $comment = $this->findComment($article, $userComment);
        Gate::authorize('delete', $comment);
        $moderate->delete($comment);

        return $this->back($article, 'comments')->with('status', __('manager.userComment.deleteComment.success'));
    }

    private function find(Journal $journal, string $address): Publication
    {
        $article = $this->articles->find($journal, $address);
        abort_unless($article?->isPublished() ?? false, 404);

        return $article;
    }

    private function findComment(Publication $article, int $id): UserComment
    {
        return UserComment::query()
            ->whereHas('publication', fn (Builder $versions) => $versions->where('submission_id', $article->submission_id))
            ->findOrFail($id)
            ->setRelation('context', $article->submission->context);
    }

    private function back(Publication $article, string $anchor): RedirectResponse
    {
        return redirect()->to("{$article->url()}?section=comments#$anchor");
    }
}
