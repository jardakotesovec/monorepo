<?php

namespace Pkp\Core\Identifiers;

use Illuminate\Support\Str;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;

/** Makes an identifier from a pattern of the context, e.g. "%j.%a". What the symbols stand for says IdentifiedKinds::symbols(). */
final readonly class Pattern
{
    /** Without signs that identifiers do not allow. */
    private const string INITIALS = '-._;()\/A-Za-z0-9';

    /** @throws MissingPart */
    public static function fill(string $pattern, Model $item, Context $context): string
    {
        $values = app(IdentifiedKinds::class)->symbols($item, $context);

        return (string) preg_replace_callback('/%[a-zA-Z]/', function (array $match) use ($values) {
            $value = $values[$match[0]] ?? null;

            return match (true) {
                $value instanceof MissingPart => throw $value,
                blank($value) => throw new MissingPart($match[0]),
                default => (string) $value,
            };
        }, $pattern);
    }

    /** The symbol for the initials of the context, as every application has it. */
    public static function initials(Context $context): string
    {
        return (string) preg_replace('/[^'.self::INITIALS.']/', '', Str::lower((string) $context->acronym->in($context->primary_locale)));
    }
}
