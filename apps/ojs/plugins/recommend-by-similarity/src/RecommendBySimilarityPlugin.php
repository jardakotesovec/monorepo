<?php

namespace RecommendBySimilarity;

use App\Queries\Articles;
use Pkp\Core\Enums\VocabularyType;
use Pkp\Core\Models\TermRow;
use Pkp\Core\Plugins\Plugin;
use Pkp\Core\Queries\WorkPage;

final class RecommendBySimilarityPlugin extends Plugin
{
    private const string PAGE = 'articlesBySimilarityPage';

    private const int PER_PAGE = 10;

    private const int MAX_KEYWORDS = 20;

    public function boot(): void
    {
        $this->fill('work.footer', 'recommend-by-similarity::articles', fn (WorkPage $work) => $this->articles($work));
    }

    /** @return array<string, mixed>|null those with most keywords in common first, then the newest */
    private function articles(WorkPage $article): ?array
    {
        $publication = $article->publication;
        $keywords = array_slice(array_unique(array_merge(...array_values(array_map(
            fn (array $terms) => array_column($terms, 'name'),
            $publication->keywords->all(),
        )))), 0, self::MAX_KEYWORDS);

        if ($keywords === []) {
            return null;
        }

        $common = TermRow::ofPublications($publication->getMorphClass())->toBase()
            ->reorder()
            ->where('controlled_vocabs.symbolic', VocabularyType::Keywords)
            ->where('controlled_vocab_entry_settings.setting_name', 'name')
            ->whereIn('controlled_vocab_entry_settings.setting_value', $keywords)
            ->groupBy('controlled_vocabs.assoc_id')
            ->select('controlled_vocabs.assoc_id')
            ->selectRaw('count(distinct controlled_vocab_entry_settings.setting_value) as shared');

        $articles = $this->app->make(Articles::class)->latest($article->submission->context)
            ->select('publications.*')
            ->joinSub($common, 'common', 'common.assoc_id', 'publications.publication_id')
            ->where('publications.submission_id', '!=', $article->submission->id)
            ->reorder('common.shared', 'desc')
            ->orderByDesc('publications.date_published')
            ->orderByDesc('publications.publication_id')
            ->paginate(self::PER_PAGE, pageName: self::PAGE)
            ->withPath($publication->url());

        return $articles->isEmpty() ? null : ['articles' => $articles];
    }
}
