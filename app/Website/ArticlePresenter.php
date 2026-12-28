<?php

namespace App\Website;

use App\Models\Contributor;
use App\Models\Journal;
use App\Models\User;
use App\Models\UserComment;
use App\Queries\ArticlePage;
use App\Queries\ArticleUsage;
use App\Queries\PublicReviews;
use App\Queries\ReaderComments;
use App\Support\Html;
use App\Website\Blocks\Blocks;
use Illuminate\Http\Request;

/** Loads all that `pages.article` shows. */
final readonly class ArticlePresenter
{
    public function __construct(
        private Blocks $blocks,
        private GalleyLinks $galleys,
        private PublicReviews $reviews,
        private ReaderComments $comments,
        private ArticleUsage $usage,
        private Themes $themes,
    ) {}

    /** @return array<string, mixed> */
    public function data(ArticlePage $article, Request $request): array
    {
        $publication = $article->publication;
        $journal = $article->submission->journal;
        $theme = $this->themes->of($journal);
        $reader = $request->user();
        $comments = $journal->enable_public_comments && $article->firstPublished !== null
            ? $this->comments->of($article, $reader, max(1, min(100000, $request->integer(ReaderComments::PAGE, 1))))
            : null;
        $usage = $article->firstPublished === null || $theme->option('usage_statistics') === 'none'
            ? null
            : $this->usage->of($article->submission, $article->firstPublished);
        $tabs = $this->tabs($this->reviews->areShown($article), $comments !== null, $theme->option('usage_statistics') !== 'none');

        return [
            'article' => $article,
            'publication' => $publication,
            'journal' => $journal,
            'title' => $publication->fullTitle(),
            'tabs' => $tabs,
            'activeTab' => $this->activeTab($request, $tabs),
            'galleys' => $this->galleys->ofArticles($journal, [$publication])[$publication->id],
            'jatsUrl' => $this->jatsUrl($article),
            'shareLinks' => $this->shareLinks($theme->option('share_options'), $article),
            'highlighted' => $this->blocks->article($theme->option('highlight_article_metadata'), $article),
            'sidebar' => $this->blocks->article($theme->option('sidebar_article_metadata'), $article),
            'metadata' => $this->blocks->article(array_keys($this->blocks->articleChoices()), $article),
            'authorsWithDetails' => $publication->contributors->filter($this->hasDetails(...)),
            'reviews' => in_array(ArticleTab::PeerReview, $tabs, true) ? $this->reviews->of($article) : null,
            'reviewsByReviewer' => $request->query('reviews') === 'reviewer',
            'comments' => $comments,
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

    private function jatsUrl(ArticlePage $article): ?string
    {
        $publication = $article->publication;

        // Without a file of the editors readers get what is made from the metadata.
        if (! $publication->jats_public_visibility) {
            return null;
        }

        return url("{$article->submission->journal->path}/article/jats/{$article->submission->id}".($article->isCurrent() ? '' : "/$publication->id"));
    }

    /**
     * To the current version, whichever one reads.
     *
     * @param  list<string>  $options
     * @return array<string, string> addresses by option
     */
    private function shareLinks(array $options, ArticlePage $article): array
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
