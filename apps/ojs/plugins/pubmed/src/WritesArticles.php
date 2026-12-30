<?php

namespace PubMed;

use App\Queries\Articles;
use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\ImportExport\Export;
use Pkp\Core\ImportExport\Run;
use Pkp\Core\Models\Publication;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Support\Html;
use Pkp\Core\Xml\XmlBuilder;
use Pkp\Core\Xml\XmlDocument;

/** One file with the current versions of articles. Each is checked by itself, so that people read which one is wrong. */
abstract class WritesArticles extends Export
{
    private const string DTD = __DIR__.'/../dtd';

    public function __construct(private readonly Articles $articles, private readonly PluginManager $plugins) {}

    final public function extension(): string
    {
        return 'xml';
    }

    /** Whether there was anything to write. */
    abstract protected function writeAll(Run $run, XmlBuilder $xml): bool;

    final public function run(Run $run): void
    {
        $xml = $this->begin(XmlBuilder::toFile($run->target()));
        $hasArticles = false;
        $xml->group('ArticleSet', [], function () use ($run, $xml, &$hasArticles) {
            $hasArticles = $this->writeAll($run, $xml);
        });
        $xml->finish();

        // The format does not allow an empty set.
        if (! $hasArticles) {
            $run->report->error(__('plugins.importexport.pubmed.error.noArticles'));
        }
    }

    /**
     * @param  \Closure(Builder<Publication>): mixed  $which
     * @return int how many there were
     */
    final protected function write(Run $run, XmlBuilder $xml, \Closure $which): int
    {
        $articles = $this->articles->online()
            ->whereHas('submission', fn (Builder $submission) => $submission->where('context_id', $run->context->id))
            ->tap($which)
            ->with(ArticleXml::RELATIONS)
            ->get();

        foreach ($articles as $article) {
            $this->writeOne($run, $xml, new ArticleXml($article, (string) $this->plugins->settings('pubmed', $run->context)->get('nlm_title')));
        }

        return $articles->count();
    }

    private function writeOne(Run $run, XmlBuilder $xml, ArticleXml $article): void
    {
        $title = Html::text($article->article->fullTitle($article->locale));
        $alone = $this->begin(new XmlBuilder);
        $alone->group('ArticleSet', [], fn () => $article->write($alone));

        foreach ($article->problems() ?: XmlDocument::dtdErrors($alone->toString(), self::DTD) as $error) {
            $run->report->error($error, $title);
        }

        $article->write($xml);
        $run->report->item(__('plugins.importexport.common.export.articles'), $title, $article->article->submission_id);
    }

    private function begin(XmlBuilder $xml): XmlBuilder
    {
        return $xml->doctype('ArticleSet', '-//NLM//DTD PubMed 2.8//EN', 'https://dtd.nlm.nih.gov/ncbi/pubmed/in/PubMed.dtd');
    }
}
