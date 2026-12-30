<?php

namespace Pkp\ReviewExport;

use Pkp\Core\Context\PublishedContext;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Xml\XmlBuilder;

/** Who publishes a work, in JATS 1.2. It has only the name "journal" for that, also for a press. */
final readonly class JournalMeta
{
    public function __construct(private XmlBuilder $xml, private WorkMetadata $metadata) {}

    public function write(): void
    {
        $this->xml->group('journal-meta', [], $this->context(...));
    }

    private function context(): void
    {
        $work = $this->metadata->work;
        $context = $work->submission->context;
        $names = $this->metadata->contextNames();
        $name = $this->metadata->contextName();
        $published = PublishedContext::of($work, $context);
        // A press has no address of its publisher.
        $address = $context::field('publisher_url') === null ? null : $context->getAttribute('publisher_url');
        $language = fn (string $locale) => ['xml:lang' => Languages::toBcp47($locale)];

        $this->xml->leaf('journal-id', $context->path, ['journal-id-type' => config('pkp.app')])
            ->leaf('journal-id', $this->metadata->contextAbbreviation(), ['journal-id-type' => 'publisher'])
            ->group('journal-title-group', [], function () use ($names, $name, $language) {
                $this->xml->leaf('journal-title', $name, $language(array_search($name, $names, true) ?: $this->metadata->locale));

                foreach (array_filter($names, fn (string $other) => $other !== $name) as $locale => $other) {
                    $this->xml->group('trans-title-group', $language($locale), fn () => $this->xml->leaf('trans-title', $other));
                }

                $this->xml->leaf('abbrev-journal-title', $this->metadata->contextAbbreviation());
            });

        foreach (['electronic' => $published->onlineIssn, 'print' => $published->printIssn] as $format => $issn) {
            $this->xml->leaf('issn', $issn, ['publication-format' => $format]);
        }

        $this->xml->group('publisher', [], function () use ($work, $context, $name, $address) {
            $this->xml->leaf('publisher-name', array_first($this->metadata->publishers()) ?? $name);

            if (filled($work->publisher_location) || filled($context->country) || filled($address)) {
                $this->xml->mixed('publisher-loc', [], function () use ($work, $context, $address) {
                    $this->xml->text((string) $work->publisher_location);

                    foreach (array_filter(['country' => $context->country, 'uri' => $address]) as $element => $text) {
                        $this->xml->group($element, [], fn () => $this->xml->text($text));
                    }
                });
            }
        })->group('self-uri', ['xlink:href' => url($context->path)]);
    }
}
