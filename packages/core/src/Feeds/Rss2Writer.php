<?php

namespace Pkp\Core\Feeds;

use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Xml\XmlBuilder;

/** https://www.rssboard.org/rss-specification */
final readonly class Rss2Writer
{
    private const array NAMESPACES = [
        'xmlns:atom' => 'http://www.w3.org/2005/Atom',
        'xmlns:cc' => 'http://web.resource.org/cc/',
        'xmlns:dc' => 'http://purl.org/dc/elements/1.1/',
        'xmlns:rdf' => 'http://www.w3.org/1999/02/22-rdf-syntax-ns#',
    ];

    public function write(Feed $feed): string
    {
        $xml = new XmlBuilder;
        $xml->group('rss', ['version' => '2.0', ...self::NAMESPACES], fn () => $xml->group('channel', [], function () use ($xml, $feed) {
            $context = $feed->context;
            $xml->group('atom:link', ['rel' => 'self', 'type' => FeedFormat::Rss2->mimeType(), 'href' => $feed->url])
                ->leaf('title', $feed->title)
                ->leaf('link', $feed->homeUrl)
                ->leaf('description', $feed->description ?: $feed->title)
                ->leaf('language', $feed->language)
                ->leaf('copyright', $feed->licenseTerms())
                ->leaf('managingEditor', $this->person($context->contact_email, $context->contact_name))
                ->leaf('webMaster', $this->person($context->support_email, $context->support_name))
                ->leaf('pubDate', $feed->updated()->toRssString())
                ->leaf('generator', ApplicationDefinition::current()->name().' '.config('pkp.version'))
                ->leaf('docs', 'https://www.rssboard.org/rss-specification')
                ->leaf('ttl', 60);

            foreach ($feed->entries as $entry) {
                $xml->group('item', [], fn () => $this->item($xml, $entry));
            }
        }));

        return $xml->toString();
    }

    private function item(XmlBuilder $xml, FeedEntry $entry): void
    {
        $xml->leaf('title', $entry->title ?: $entry->url)
            ->leaf('link', $entry->url)
            ->leaf('description', $entry->summary)
            ->leaf('dc:creator', $entry->byline ?? implode(', ', $entry->authors));

        foreach ($entry->terms as $term) {
            $xml->leaf('category', $term->name, ['domain' => $term->scheme()]);
        }

        $xml->leaf('dc:rights', trim("$entry->copyright $entry->licenseUrl"));

        if ($entry->licenseUrl) {
            $xml->group('cc:license', ['rdf:resource' => $entry->licenseUrl]);
        }

        $xml->leaf('guid', $entry->url, ['isPermaLink' => 'true'])
            ->leaf('pubDate', $entry->published->toRssString());
    }

    private function person(?string $email, ?string $name): ?string
    {
        return blank($email) ? null : $email.(blank($name) ? '' : " ($name)");
    }
}
