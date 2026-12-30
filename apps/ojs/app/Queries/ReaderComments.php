<?php

namespace App\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserComment;
use Pkp\Core\Queries\WorkPage;

/** What readers wrote about an article. */
final class ReaderComments
{
    public const string PAGE = 'commentsPage';

    /** Of one version there are never more on a page. */
    private const int MOST = 1000;

    /** @return LengthAwarePaginator<int, UserComment> the discussion of the current version, then those of the versions before; the newest first within a version */
    public function of(WorkPage $article, ?User $reader, int $page): LengthAwarePaginator
    {
        $ids = $article->versions->map(fn (Publication $version) => (int) $version->id)->values();
        $order = $ids->map(fn (int $id, int $place) => "when $id then $place")->implode(' ');

        $comments = $this->visible($reader)
            ->whereIn('publication_id', $ids)
            ->when($order !== '', fn ($query) => $query->orderByRaw("case publication_id $order end"))
            ->latest('user_comment_id')
            ->paginate($article->submission->context->items_per_page, pageName: self::PAGE, page: $page);

        return $this->complete($comments, $article);
    }

    /**
     * Each version with its own: the newest ones, more of them with every page that is asked for.
     *
     * @return list<VersionComments>
     */
    public function byVersion(WorkPage $article, ?User $reader, int $page): array
    {
        $many = min(self::MOST, $page * $article->submission->context->items_per_page);

        return $article->versions->map(function (Publication $version) use ($article, $reader, $page, $many) {
            $comments = $this->complete(
                $this->visible($reader)->where('publication_id', $version->id)->latest('user_comment_id')->paginate($many, pageName: self::PAGE, page: 1),
                $article,
            );

            return new VersionComments(
                $version,
                $comments->getCollection(),
                $comments->total(),
                $comments->hasMorePages() && $many < self::MOST ? $comments->url($page + 1) : null,
            );
        })->values()->all();
    }

    /** @return Builder<UserComment> */
    private function visible(?User $reader): Builder
    {
        return UserComment::query()
            ->visibleTo($reader)
            ->with(['user', 'reports' => fn ($reports) => $reports->where('user_id', $reader->id ?? 0)]);
    }

    /**
     * @param  LengthAwarePaginator<int, UserComment>  $comments
     * @return LengthAwarePaginator<int, UserComment>
     */
    private function complete(LengthAwarePaginator $comments, WorkPage $article): LengthAwarePaginator
    {
        $versions = $article->versions->keyBy('publication_id');
        $comments->getCollection()->each(fn (UserComment $comment) => $comment
            ->setRelation('publication', $versions[$comment->publication_id])
            ->setRelation('context', $article->submission->context));

        return $comments->withPath($article->publication->url())->appends('section', 'comments');
    }
}
