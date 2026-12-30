<?php

namespace Pkp\Core\Dois;

use Pkp\Core\Enums\DoiCreationTime;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;

/** How a context uses DOIs. */
final readonly class DoiSettings
{
    /** @var array<string, string|null> what gets a DOI, as in DoiItems::types(); empty if DOIs are off */
    public array $types;

    public ?string $prefix;

    public DoiCreationTime $creationTime;

    /** Every major version has a DOI of its own. Otherwise all versions share one. */
    public bool $versioned;

    public function __construct(public Context $context)
    {
        $this->types = $context->enable_dois ? array_intersect_key(self::possibleTypes(), array_flip($context->enabled_doi_types)) : [];
        $this->prefix = $context->doi_prefix ?: null;
        $this->creationTime = DoiCreationTime::tryFrom($context->doi_creation_time) ?? DoiCreationTime::Never;
        $this->versioned = $context->doi_versioning;
    }

    /** @return array<string, string|null> see DoiItems::types() */
    public static function possibleTypes(): array
    {
        return app(DoiItems::class)->types();
    }

    /** @return list<string> types that belong to no work */
    public static function typesBesideWorks(): array
    {
        return array_keys(self::possibleTypes(), null, true);
    }

    /** @return list<string> as they were chosen. Older values can name types that no longer exist */
    public static function chosenTypes(Context $context): array
    {
        return array_values(array_intersect($context->enabled_doi_types, array_keys(self::possibleTypes())));
    }

    public function has(string $type): bool
    {
        return array_key_exists($type, $this->types);
    }

    /** Whether suffixes are typed in by hand. Then nothing gets a DOI by itself. */
    public function isManual(): bool
    {
        return $this->context->doi_suffix_type === 'customId';
    }

    /** Some types never have a pattern, such as reviews. */
    public function usesPattern(string $type): bool
    {
        return $this->context->doi_suffix_type === 'customPattern' && Context::field("doi_{$type}_suffix_pattern") !== null;
    }

    public function pattern(string $type): ?string
    {
        return $this->context->getAttribute("doi_{$type}_suffix_pattern") ?: null;
    }

    /** Versions of a submission with the same key have the same DOI. */
    public function family(Publication $publication): string
    {
        return $this->versioned ? "{$publication->version_stage?->value}-$publication->version_major" : '';
    }

    public function ensureEnabled(): self
    {
        return $this->types === []
            ? throw new StateConflict('dois_disabled', __('doi.authorization.enabledRequired'))
            : $this;
    }
}
