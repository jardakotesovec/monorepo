<?php

namespace App\Queries;

use App\Models\Publication;
use App\Models\User;
use App\Models\UserComment;
use Illuminate\Pagination\LengthAwarePaginator;

/** What readers wrote about an article: the discussion of the current version, then those of the versions before. */
final class ReaderComments
{
    public const string PAGE = 'commentsPage';

    /** @return LengthAwarePaginator<int, UserComment> the newest first within a version */
    public function of(ArticlePage $article, ?User $reader, int $page): LengthAwarePaginator
    {
        $ids = $article->versions->map(fn (Publication $version) => (int) $version->id)->values();
        $order = $ids->map(fn (int $id, int $place) => "when $id then $place")->implode(' ');

        $comments = UserComment::query()
            ->whereIn('publication_id', $ids)
            ->visibleTo($reader)
            ->with(['user', 'reports' => fn ($reports) => $reports->where('user_id', $reader->id ?? 0)])
            ->when($order !== '', fn ($query) => $query->orderByRaw("case publication_id $order end"))
            ->latest('user_comment_id')
            ->paginate($article->submission->journal->items_per_page, pageName: self::PAGE, page: $page)
            ->withPath($article->publication->url())
            ->appends('section', 'comments');

        $versions = $article->versions->keyBy('publication_id');
        $comments->getCollection()->each(fn (UserComment $comment) => $comment
            ->setRelation('publication', $versions[$comment->publication_id])
            ->setRelation('journal', $article->submission->journal));

        return $comments;
    }
}
