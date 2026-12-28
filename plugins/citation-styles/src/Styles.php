<?php

namespace CitationStyles;

use App\Queries\ArticlePage;

/** The styles that come with the plugin, from https://github.com/citation-style-language/styles. */
final class Styles
{
    public const string DEFAULT = 'apa';

    public const array LABELS = [
        'associacao-brasileira-de-normas-tecnicas' => 'plugins.generic.citationStyleLanguage.style.associacao-brasileira-de-normas-tecnicas',
        'acm-sig-proceedings' => 'plugins.generic.citationStyleLanguage.style.acm-sig-proceedings',
        'acs-nano' => 'plugins.generic.citationStyleLanguage.style.acs-nano',
        'ama' => 'plugins.generic.citationStyleLanguage.style.ama',
        'apa' => 'plugins.generic.citationStyleLanguage.style.apa',
        'chicago-author-date' => 'plugins.generic.citationStyleLanguage.style.chicago-author-date',
        'harvard-cite-them-right' => 'plugins.generic.citationStyleLanguage.style.harvard-cite-them-right',
        'ieee' => 'plugins.generic.citationStyleLanguage.style.ieee',
        'modern-language-association' => 'plugins.generic.citationStyleLanguage.style.modern-language-association',
        'turabian-fullnote-bibliography' => 'plugins.generic.citationStyleLanguage.style.turabian-fullnote-bibliography',
        'vancouver' => 'plugins.generic.citationStyleLanguage.style.vancouver',
    ];

    /** Of the page with the citation in this style. */
    public static function address(ArticlePage $article, string $style): string
    {
        return self::page("get/$style", $article);
    }

    /** Of the file for reference managers. */
    public static function download(ArticlePage $article, string $format): string
    {
        return self::page("download/$format", $article);
    }

    private static function page(string $path, ArticlePage $article): string
    {
        return url("{$article->submission->journal->path}/citationstylelanguage/$path").'?'.http_build_query([
            'submissionId' => $article->submission->id,
            'publicationId' => $article->publication->id,
        ]);
    }
}
