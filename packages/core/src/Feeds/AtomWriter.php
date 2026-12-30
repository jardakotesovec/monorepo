<?php

namespace Pkp\Core\Feeds;

use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Xml\XmlBuilder;

/** https://www.rfc-editor.org/rfc/rfc4287 */
final readonly class AtomWriter
{
    public function write(Feed $feed): string
    {
        $xml = new XmlBuilder;
        $xml->group('feed', ['xmlns' => 'http://www.w3.org/2005/Atom'], function () use ($xml, $feed) {
            $xml->leaf('id', $feed->url)
                ->leaf('title', $feed->title)
                ->leaf('subtitle', $feed->description)
                ->leaf('updated', $feed->updated()->toAtomString())
                ->group('author', [], fn () => $xml->leaf('name', $feed->context->contact_name ?: $feed->name)->leaf('email', $feed->context->contact_email))
                ->group('link', ['rel' => 'alternate', 'href' => $feed->homeUrl])
                ->group('link', ['rel' => 'self', 'type' => FeedFormat::Atom->mimeType(), 'href' => $feed->url])
                ->leaf('generator', ApplicationDefinition::current()->name(), ['uri' => ApplicationDefinition::current()->homepage(), 'version' => config('pkp.version')]);

            foreach ($feed->entries as $entry) {
                $xml->group('entry', [], fn () => $this->entry($xml, $entry));
            }
        });

        return $xml->toString();
    }

    private function entry(XmlBuilder $xml, FeedEntry $entry): void
    {
        $xml->leaf('id', $entry->url)
            ->leaf('title', $entry->title ?: $entry->url)
            ->leaf('updated', $entry->updated->toAtomString());

        foreach ($entry->authors as $name) {
            $xml->group('author', [], fn () => $xml->leaf('name', $name));
        }

        $xml->group('link', ['rel' => 'alternate', 'href' => $entry->url])
            ->leaf('summary', $entry->summary, ['type' => 'html', 'xml:base' => $entry->url]);

        foreach ($entry->terms as $term) {
            $xml->group('category', ['term' => $term->name, 'label' => $term->label, 'scheme' => $term->scheme()]);
        }

        $xml->leaf('published', $entry->published->toAtomString())
            ->leaf('rights', $entry->copyright);
    }
}
