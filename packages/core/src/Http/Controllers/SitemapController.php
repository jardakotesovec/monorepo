<?php

namespace Pkp\Core\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Pkp\Core\Models\Context;
use Pkp\Core\Routing\ContextDirectory;
use Pkp\Core\Routing\UrlGenerator;
use Pkp\Core\Sitemap\ContextSitemap;
use Pkp\Core\Sitemap\SitemapPage;
use Pkp\Core\Sitemap\SitemapWriter;

/** Tells search engines which pages there are. */
final readonly class SitemapController
{
    public function __construct(private ContextSitemap $sitemap, private SitemapWriter $writer) {}

    /** Those of all contexts. An index cannot have other indexes in it. */
    public function site(): Response
    {
        $contexts = Context::query()->where('enabled', true)->orderBy('seq')->get()->filter(ContextSitemap::includes(...));

        return $this->xml($this->writer->index($contexts->flatMap($this->sitemap->parts(...))->map(fn (string $url) => new SitemapPage($url))));
    }

    public function context(Context $context): Response
    {
        abort_unless(ContextSitemap::includes($context), 404);
        $parts = $this->sitemap->parts($context);

        return $this->xml(count($parts) > 1
            ? $this->writer->index(array_map(fn (string $url) => new SitemapPage($url), $parts))
            : $this->writer->pages((function () use ($context) {
                yield from $this->sitemap->pages($context);
                yield from $this->sitemap->works($context, 1);
            })()));
    }

    /** @param string $part "pages", or the number of one with works */
    public function part(Context $context, string $part): Response
    {
        abort_unless(ContextSitemap::includes($context), 404);
        $parts = $this->sitemap->parts($context);
        abort_unless(count($parts) > 1 && ($part === 'pages' || $part < count($parts)), 404);

        return $this->xml($this->writer->pages($part === 'pages' ? $this->sitemap->pages($context) : $this->sitemap->works($context, (int) $part)));
    }

    /** Everything may be read. Pages that should not be found say so themselves. */
    public function robots(Request $request, ContextDirectory $contexts, UrlGenerator $urls): Response
    {
        // A context with its own address has a sitemap there, others are in that of the site.
        $owner = $contexts->pathForHost($request->getHost()) ?? 'index';

        return new Response(
            "User-agent: *\nDisallow:\n\nSitemap: {$urls->forAnyLanguage(fn () => url("$owner/sitemap"))}\n",
            headers: ['Content-Type' => 'text/plain; charset=utf-8'],
        );
    }

    private function xml(string $xml): Response
    {
        return new Response($xml, headers: ['Content-Type' => 'text/xml; charset=utf-8']);
    }
}
