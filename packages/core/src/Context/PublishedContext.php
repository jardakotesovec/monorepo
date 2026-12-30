<?php

namespace Pkp\Core\Context;

use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;
use Pkp\Core\Support\Localized;

/** The context as it was called when something was published in it, or as it is now for what has no such identity. */
final readonly class PublishedContext
{
    private function __construct(
        public Localized $names,
        public ?string $abbreviation,
        public ?string $publisher,
        public ?string $onlineIssn,
        public ?string $printIssn,
        public string $locale,
    ) {}

    public static function of(Model $published, Context $context): self
    {
        $isStamped = ContextIdentity::isNotedIn($published);
        $locale = $isStamped ? $published->getAttribute('journal_primary_locale') : $context->primary_locale;

        return new self(
            names: $published->getAttribute('journal_name')->isEmpty() ? $context->name : $published->getAttribute('journal_name'),
            abbreviation: $published->getAttribute('journal_abbreviation')->best($locale) ?? $context->abbreviation->best($locale) ?? $context->acronym->best($locale),
            publisher: ($isStamped ? $published->getAttribute('publisher') : self::publisherOf($context)) ?: null,
            onlineIssn: ($isStamped ? $published->getAttribute('online_issn') : $context->online_issn) ?: null,
            printIssn: ($isStamped ? $published->getAttribute('print_issn') : $context->print_issn) ?: null,
            locale: $locale,
        );
    }

    /** Some applications have a field for the publisher itself, the others only the institution behind the context. */
    public static function publisherOf(Context $context): ?string
    {
        return $context::field('publisher') === null ? $context->publisher_institution : $context->getAttribute('publisher');
    }

    public function name(): string
    {
        return (string) $this->names->best($this->locale);
    }

    /** The online one if there are both. */
    public function issn(): ?string
    {
        return $this->issns()[0] ?? null;
    }

    /** @return list<string> online first */
    public function issns(): array
    {
        return array_values(array_filter([$this->onlineIssn, $this->printIssn]));
    }
}
