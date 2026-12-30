<?php

namespace CitationStyles;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Context;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Queries\WorkPage;
use Pkp\Core\Queries\Works;
use Pkp\Core\Support\Html;
use Pkp\Core\Website\Head;

/** How to cite a work: a page for readers, which the script shows in a window, and files for reference managers. */
final readonly class CitationController
{
    public function __construct(private Works $works, private KindOfWork $kind, private PluginManager $plugins) {}

    public function show(Request $request, Context $context, string $style): View|JsonResponse
    {
        $cited = $this->kind->cited($this->work($request, $context), $request);
        $citation = $this->citation($cited);
        abort_unless(isset($citation->styles()[$style]), 404);

        if ($request->query('return') === 'json') {
            return response()->json(['status' => true, 'content' => $citation->html($style)]);
        }

        return view('citation-styles::citation', [
            'head' => Head::page(__('submission.howToCite'))->noIndex(),
            'title' => $cited->title,
            'back' => $cited->page,
            'citation' => $citation->html($style),
            'active' => $style,
            'styles' => $citation->styles(),
            'downloads' => $citation->downloads(),
        ]);
    }

    public function download(Request $request, Context $context, string $format): Response
    {
        $cited = $this->kind->cited($this->work($request, $context), $request);
        $citation = $this->citation($cited);
        $file = isset($citation->downloads()[$format]) ? ReferenceFile::tryFrom($format) : null;
        abort_if($file === null, 404);

        $name = Str::limit(Str::slug(Html::text($cited->work->publication->title->best()), language: Languages::toBcp47(app()->getLocale())), 60, '');
        $name = rtrim($name, '-') ?: $cited->work->submission->id;

        return response($file->write($citation->data()))->withHeaders([
            'Content-Type' => "{$file->type()}; charset=utf-8",
            'Content-Disposition' => "attachment; filename=\"$name.{$file->extension()}\"",
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    private function work(Request $request, Context $context): WorkPage
    {
        $version = $request->integer('publicationId') ?: null;
        $publication = $this->works->find($context, (string) $request->integer('submissionId'), $version) ?? abort(404);
        abort_unless($publication->isPublished() || $request->user()?->can('preview', $publication), 404);

        return $this->works->page($publication, [...WorkMetadata::relations(), 'contributors.roles', 'section']);
    }

    private function citation(Cited $cited): WorkCitation
    {
        return new WorkCitation($cited, $this->plugins->settings('citation-styles', $cited->work->submission->context));
    }
}
