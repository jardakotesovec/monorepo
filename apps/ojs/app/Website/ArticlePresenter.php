<?php

namespace App\Website;

use App\Queries\Articles;
use App\Queries\ArticleUsage;
use App\Queries\ReaderComments;
use App\Website\Blocks\Article\CoverImageBlock;
use Illuminate\Http\Request;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserComment;
use Pkp\Core\Queries\PublicReviews;
use Pkp\Core\Queries\WorkPage;
use Pkp\Core\Support\Html;
use Pkp\Core\Website\Blocks\WorkBlocks;
use Pkp\Core\Website\Themes;

/** Loads all that `pages.article` shows. */
final readonly class ArticlePresenter
{
    public function __construct(
        private WorkBlocks $blocks,
        private CoverImageBlock $cover,
        private GalleyLinks $galleys,
        private PublicReviews $reviews,
        private ReaderComments $comments,
        private ArticleUsage $usage,
        private Themes $themes,
    ) {}

    /** @return array<string, mixed> */
    public function data(WorkPage $article, Request $request): array
    {
        $publication = $article->publication;
        $journal = $article->submission->context;
        $contents = $this->themes->of($journal)->contents();
        $reader = $request->user();
        $hasComments = $journal->enable_public_comments && $article->firstPublished !== null;
        $commentsPage = max(1, min(100000, $request->integer(ReaderComments::PAGE, 1)));
        $usage = $article->firstPublished === null || ! $contents->showsUsage
            ? null
            : $this->usage->of($article->submission, $article->firstPublished);
        $tabs = $this->tabs($this->reviews->areShown($article), $hasComments, $contents->showsUsage);

        return [
            'article' => $article,
            'publication' => $publication,
            'context' => $journal,
            'issue' => Articles::issueOf($publication)?->setRelation('context', $journal),
            // The picture and, if it is that of the issue, the address of the issue.
            'cover' => $this->cover->data($article),
            'title' => $publication->fullTitle(),
            'tabs' => $tabs,
            'activeTab' => $this->activeTab($request, $tabs),
            'galleys' => $this->galleys->ofArticles($journal, [$publication])[$publication->id],
            'jatsUrl' => $this->jatsUrl($article),
            'shareLinks' => $this->shareLinks($contents->shareLinks, $article),
            'highlighted' => $this->blocks->of($contents->highlightedMetadata, $article),
            'sidebar' => $this->blocks->of($contents->sidebarMetadata, $article),
            'metadata' => $this->blocks->of(array_keys($this->blocks->choices()), $article),
            'authorsWithDetails' => $publication->contributors->filter($this->hasDetails(...)),
            'reviews' => in_array(ArticleTab::PeerReview, $tabs, true) ? $this->reviews->of($article) : null,
            'reviewsByReviewer' => $request->query('reviews') === 'reviewer',
            'comments' => $hasComments && ! $contents->commentsByVersion ? $this->comments->of($article, $reader, $commentsPage) : null,
            'commentsByVersion' => $hasComments && $contents->commentsByVersion ? $this->comments->byVersion($article, $reader, $commentsPage) : null,
            'commentCount' => (int) $article->versions->sum('user_comments_count'),
            'canComment' => $this->canComment($reader, $journal),
            'usage' => $usage,
        ];
    }

    /** @return list<ArticleTab> */
    private function tabs(bool $hasReviews, bool $hasComments, bool $hasMetrics): array
    {
        return array_values(array_filter(ArticleTab::cases(), fn (ArticleTab $tab) => match ($tab) {
            ArticleTab::PeerReview => $hasReviews,
            ArticleTab::Comments => $hasComments,
            ArticleTab::Metrics => $hasMetrics,
            default => true,
        }));
    }

    /**
     * Links in DOIs of reviews say "tab" instead of "section".
     *
     * @param  list<ArticleTab>  $tabs
     */
    private function activeTab(Request $request, array $tabs): ArticleTab
    {
        $asked = $request->query('section') ?? $request->query('tab');
        $tab = is_string($asked) ? ArticleTab::tryFrom($asked) : null;

        return in_array($tab, $tabs, true) ? $tab : ArticleTab::Article;
    }

    private function jatsUrl(WorkPage $article): ?string
    {
        $publication = $article->publication;

        // Without a file of the editors readers get what is made from the metadata.
        if (! $publication->jats_public_visibility) {
            return null;
        }

        return url("{$article->submission->context->path}/article/jats/{$article->submission->id}".($article->isCurrent() ? '' : "/$publication->id"));
    }

    /**
     * To the current version, whichever one reads.
     *
     * @param  list<string>  $options
     * @return array<string, string> addresses by option
     */
    private function shareLinks(array $options, WorkPage $article): array
    {
        $current = $article->submission->currentPublication ?? $article->publication;
        $url = $current->url();
        [$link, $title] = [rawurlencode($url), rawurlencode(Html::text($current->fullTitle()))];

        return array_filter(array_map(fn (string $option) => match ($option) {
            'email' => "mailto:?subject=$title&body=$link",
            'whatsapp' => "https://wa.me/?text=$title%20$link",
            'facebook' => "https://www.facebook.com/sharer/sharer.php?u=$link",
            'x' => "https://x.com/intent/tweet?text=$title&url=$link",
            'reddit' => "https://www.reddit.com/submit?title=$title&url=$link",
            'linkedin' => "https://www.linkedin.com/sharing/share-offsite/?url=$link",
            'telegram' => "https://t.me/share/url?text=$title&url=$link",
            'copy' => $url,
            default => null,
        }, array_combine($options, $options)));
    }

    private function hasDetails(Contributor $contributor): bool
    {
        return ! $contributor->biography->isEmpty()
            || $contributor->affiliations->isNotEmpty()
            || $contributor->roles->isNotEmpty()
            || $contributor->creditRoles->isNotEmpty();
    }

    private function canComment(?User $reader, Journal $journal): bool
    {
        return $reader?->can('create', [UserComment::class, $journal]) ?? false;
    }
}
