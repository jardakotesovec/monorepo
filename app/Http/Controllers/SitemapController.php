<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Routing\JournalDirectory;
use App\Routing\UrlGenerator;
use App\Sitemap\JournalSitemap;
use App\Sitemap\SitemapPage;
use App\Sitemap\SitemapWriter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Tells search engines which pages there are. */
final readonly class SitemapController
{
    public function __construct(private JournalSitemap $sitemap, private SitemapWriter $writer) {}

    /** Those of all journals. An index cannot have other indexes in it. */
    public function site(): Response
    {
        $journals = Journal::query()->where('enabled', true)->orderBy('seq')->get()->filter(JournalSitemap::includes(...));

        return $this->xml($this->writer->index($journals->flatMap($this->sitemap->parts(...))->map(fn (string $url) => new SitemapPage($url))));
    }

    public function journal(Journal $journal): Response
    {
        abort_unless(JournalSitemap::includes($journal), 404);
        $parts = $this->sitemap->parts($journal);

        return $this->xml(count($parts) > 1
            ? $this->writer->index(array_map(fn (string $url) => new SitemapPage($url), $parts))
            : $this->writer->pages((function () use ($journal) {
                yield from $this->sitemap->pages($journal);
                yield from $this->sitemap->articles($journal, 1);
            })()));
    }

    /** @param string $part "pages", or the number of one with articles */
    public function part(Journal $journal, string $part): Response
    {
        abort_unless(JournalSitemap::includes($journal), 404);
        $parts = $this->sitemap->parts($journal);
        abort_unless(count($parts) > 1 && ($part === 'pages' || $part < count($parts)), 404);

        return $this->xml($this->writer->pages($part === 'pages' ? $this->sitemap->pages($journal) : $this->sitemap->articles($journal, (int) $part)));
    }

    /** Everything may be read. Pages that should not be found say so themselves. */
    public function robots(Request $request, JournalDirectory $journals, UrlGenerator $urls): Response
    {
        // A journal with its own address has a sitemap there, others are in that of the site.
        $owner = $journals->pathForHost($request->getHost()) ?? 'index';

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
