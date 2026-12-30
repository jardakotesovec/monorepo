<?php

namespace Pkp\Core\Context;

use Pkp\Core\Events\NotingContextIdentity;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;

/**
 * How a context is called when something is published in it. What is published
 * keeps it, so that it is cited in the same way after the context is renamed.
 */
final class ContextIdentity
{
    /** What belongs to it, by the names in the database. An application may not have all of them. */
    public const array FIELDS = [
        'contextName', 'contextAbbreviation', 'contextPrimaryLocale', 'publisher', 'publisherLocation', 'onlineIssn', 'printIssn', 'codeType', 'codeValue',
    ];

    /** Set the attributes, without saving. What has an identity from an earlier time keeps it. */
    public function giveTo(Model $published, Context $context): void
    {
        if (! self::isNotedIn($published)) {
            $this->replace($published, $context);
        }
    }

    /** By the present one, without saving. */
    public function replace(Model $published, Context $context): void
    {
        $published->fill([
            'journal_name' => $context->name->all(),
            'journal_abbreviation' => $context->acronym->with($context->abbreviation->all())->all(),
            'journal_primary_locale' => $context->primary_locale,
            'publisher' => $context->publisher_institution,
            'online_issn' => $context->online_issn,
            'print_issn' => $context->print_issn,
        ]);
        NotingContextIdentity::dispatch($published, $context);
    }

    /** Not in what was published before version 3.6. */
    public static function isNotedIn(Model $published): bool
    {
        return filled($published->getAttribute('journal_primary_locale'));
    }
}
