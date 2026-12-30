<?php

namespace Pkp\Core\Sitemap;

use Pkp\Core\Xml\XmlBuilder;

/** https://www.sitemaps.org/protocol.html */
final readonly class SitemapWriter
{
    private const string NAMESPACE = 'http://www.sitemaps.org/schemas/sitemap/0.9';

    /** @param iterable<SitemapPage> $pages */
    public function pages(iterable $pages): string
    {
        return $this->write('urlset', 'url', $pages);
    }

    /** @param iterable<SitemapPage> $sitemaps the addresses of others */
    public function index(iterable $sitemaps): string
    {
        return $this->write('sitemapindex', 'sitemap', $sitemaps);
    }

    /** @param iterable<SitemapPage> $entries */
    private function write(string $root, string $element, iterable $entries): string
    {
        $xml = new XmlBuilder;
        $xml->group($root, ['xmlns' => self::NAMESPACE], function () use ($xml, $element, $entries) {
            foreach ($entries as $entry) {
                $xml->group($element, [], fn () => $xml->leaf('loc', $entry->url)->leaf('lastmod', $entry->changed?->toAtomString()));
            }
        });

        return $xml->toString();
    }
}
