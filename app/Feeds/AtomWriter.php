<?php

namespace App\Feeds;

use App\Xml\XmlBuilder;

/** https://www.rfc-editor.org/rfc/rfc4287 */
final readonly class AtomWriter
{
    public function write(Feed $feed): string
    {
        $xml = new XmlBuilder;
        $xml->group('feed', ['xmlns' => 'http://www.w3.org/2005/Atom', 'xml:lang' => $feed->language], function () use ($xml, $feed) {
            $xml->leaf('id', $feed->url)
                ->leaf('title', $feed->title)
                ->leaf('subtitle', $feed->description)
                ->leaf('updated', $feed->updated()->toAtomString())
                ->group('author', [], fn () => $xml->leaf('name', $feed->journal->contact_name ?: $feed->name)->leaf('email', $feed->journal->contact_email))
                ->group('link', ['rel' => 'alternate', 'type' => 'text/html', 'href' => $feed->homeUrl])
                ->group('link', ['rel' => 'self', 'type' => FeedFormat::Atom->mimeType(), 'href' => $feed->url])
                ->leaf('generator', 'Open Journal Systems', ['uri' => 'https://pkp.sfu.ca/ojs/', 'version' => config('ojs.version')]);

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
            ->leaf('updated', $entry->updated->toAtomString())
            ->leaf('published', $entry->published->toAtomString());

        foreach ($entry->authors as $name) {
            $xml->group('author', [], fn () => $xml->leaf('name', $name));
        }

        $xml->group('link', ['rel' => 'alternate', 'type' => 'text/html', 'href' => $entry->url])
            ->leaf('summary', $entry->summary, ['type' => 'html', 'xml:base' => $entry->url]);

        foreach ($entry->terms as $term) {
            $xml->group('category', ['term' => $term->name, 'label' => $term->label, 'scheme' => $term->scheme()]);
        }

        $xml->leaf('rights', $entry->copyright);
    }
}
