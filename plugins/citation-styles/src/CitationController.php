<?php

namespace CitationStyles;

use App\Localization\Languages;
use App\Models\Journal;
use App\Plugins\PluginManager;
use App\Plugins\PluginSettings;
use App\Queries\ArticlePage;
use App\Queries\Articles;
use App\Support\Html;
use App\Website\Head;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** How to cite an article: a page for readers, which the script shows in a window, and files for reference managers. */
final readonly class CitationController
{
    public function __construct(private Articles $articles, private PluginManager $plugins) {}

    public function show(Request $request, Journal $journal, string $style): View|JsonResponse
    {
        $settings = $this->settings($journal);
        $primary = $settings->get('primary_citation_style');
        $styles = array_filter(Styles::LABELS, fn (string $id) => $id === $primary || in_array($id, $settings->get('enabled_citation_styles'), true), ARRAY_FILTER_USE_KEY);
        abort_unless(isset($styles[$style]), 404);

        $article = $this->article($request, $journal);
        $citation = Citation::html(new CitationData($article, $this->place($article, $settings)), $style);

        if ($request->query('return') === 'json') {
            return response()->json(['status' => true, 'content' => $citation]);
        }

        return view('citation-styles::citation', [
            'head' => Head::page(__('submission.howToCite'))->noIndex(),
            'title' => $article->publication->fullTitle(),
            'back' => $article->publication->url(),
            'citation' => $citation,
            'active' => $style,
            'styles' => array_map(fn (string $id) => Styles::address($article, $id), array_combine(array_keys($styles), array_keys($styles))),
            'downloads' => collect($settings->get('enabled_citation_downloads'))->mapWithKeys(fn (string $format) => [$format => Styles::download($article, $format)])->all(),
        ]);
    }

    public function download(Request $request, Journal $journal, string $format): Response
    {
        $settings = $this->settings($journal);
        $file = in_array($format, $settings->get('enabled_citation_downloads'), true) ? ReferenceFile::tryFrom($format) : null;
        abort_if($file === null, 404);

        $article = $this->article($request, $journal);
        $name = Str::limit(Str::slug(Html::text($article->publication->title->best()), language: Languages::toBcp47(app()->getLocale())), 60, '') ?: $article->submission->id;

        return response($file->write(new CitationData($article, $this->place($article, $settings))))->withHeaders([
            'Content-Type' => "{$file->type()}; charset=utf-8",
            'Content-Disposition' => "attachment; filename=\"$name.{$file->extension()}\"",
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    private function article(Request $request, Journal $journal): ArticlePage
    {
        $version = $request->integer('publicationId') ?: null;
        $publication = $this->articles->find($journal, (string) $request->integer('submissionId'), $version) ?? abort(404);
        abort_unless($publication->isPublished() || $request->user()?->can('preview', $publication), 404);

        return $this->articles->page($publication);
    }

    /** What is published keeps the place that was noted then, as it keeps the name of the journal. */
    private function place(ArticlePage $article, PluginSettings $settings): ?string
    {
        return $article->publication->isPublished()
            ? $article->publication->publisher_location
            : $settings->get('publisher_location');
    }

    private function settings(Journal $journal): PluginSettings
    {
        return $this->plugins->settings('citation-styles', $journal);
    }
}
