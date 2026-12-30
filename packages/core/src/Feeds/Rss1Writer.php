<?php

namespace Pkp\Core\Feeds;

use Pkp\Core\Context\PublishedContext;
use Pkp\Core\Xml\XmlBuilder;

/** RSS 1.0, which is RDF. https://web.resource.org/rss/1.0/spec */
final readonly class Rss1Writer
{
    private const array NAMESPACES = [
        'xmlns' => 'http://purl.org/rss/1.0/',
        'xmlns:cc' => 'http://web.resource.org/cc/',
        'xmlns:dc' => 'http://purl.org/dc/elements/1.1/',
        'xmlns:prism' => 'http://prismstandard.org/namespaces/1.2/basic/',
        'xmlns:rdf' => 'http://www.w3.org/1999/02/22-rdf-syntax-ns#',
        'xmlns:taxo' => 'http://purl.org/rss/1.0/modules/taxonomy/',
    ];

    public function write(Feed $feed): string
    {
        $xml = new XmlBuilder;
        $xml->group('rdf:RDF', self::NAMESPACES, function () use ($xml, $feed) {
            $xml->group('channel', ['rdf:about' => $feed->homeUrl], fn () => $this->channel($xml, $feed));

            foreach ($feed->entries as $entry) {
                $xml->group('item', ['rdf:about' => $entry->url], fn () => $this->item($xml, $entry));
            }
        });

        return $xml->toString();
    }

    private function channel(XmlBuilder $xml, Feed $feed): void
    {
        $context = $feed->context;
        $xml->leaf('title', $feed->title)
            ->leaf('link', $feed->homeUrl)
            ->leaf('description', $feed->description ?: $feed->title)
            ->leaf('dc:publisher', PublishedContext::publisherOf($context) ?: $feed->name)
            ->leaf('dc:language', $feed->language)
            ->leaf('prism:publicationName', $feed->name)
            ->leaf('prism:issn', $context->print_issn ?: $context->online_issn)
            ->leaf('prism:copyright', $feed->licenseTerms())
            ->group('items', [], fn () => $xml->group('rdf:Seq', [], function () use ($xml, $feed) {
                foreach ($feed->entries as $entry) {
                    $xml->group('rdf:li', ['rdf:resource' => $entry->url]);
                }
            }));
    }

    private function item(XmlBuilder $xml, FeedEntry $entry): void
    {
        $xml->leaf('title', $entry->title ?: $entry->url)
            ->leaf('link', $entry->url)
            ->leaf('description', $entry->summary);

        foreach ($entry->terms as $term) {
            $xml->group('dc:subject', [], fn () => $xml->group('rdf:Description', [], fn () => $xml
                ->group('taxo:topic', ['rdf:resource' => $term->scheme()])
                ->leaf('rdf:value', $term->name)));
        }

        foreach ($entry->authors as $name) {
            $xml->leaf('dc:creator', $name);
        }

        $xml->leaf('dc:rights', trim("$entry->copyright $entry->licenseUrl"));

        if ($entry->licenseUrl) {
            $xml->group('cc:license', ['rdf:resource' => $entry->licenseUrl]);
        }

        $xml->leaf('dc:date', $entry->published->toDateString())
            ->leaf('prism:publicationDate', $entry->published->toDateString())
            ->leaf('prism:startingPage', $entry->pages[0] ?? null)
            ->leaf('prism:endingPage', $entry->pages[1] ?? null)
            ->leaf('prism:doi', $entry->doi);
    }
}
