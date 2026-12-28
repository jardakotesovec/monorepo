<?php

namespace App\Dois;

use App\Enums\DoiCreationTime;
use App\Enums\DoiType;
use App\Exceptions\StateConflict;
use App\Models\Journal;
use App\Models\Publication;

/** How a journal uses DOIs. */
final readonly class DoiSettings
{
    /** @var list<DoiType> empty if DOIs are off */
    public array $types;

    public ?string $prefix;

    public DoiCreationTime $creationTime;

    /** Every major version has a DOI of its own. Otherwise all versions share one. */
    public bool $versioned;

    public function __construct(public Journal $journal)
    {
        $this->types = $journal->enable_dois
            // Older values may name types that no longer exist.
            ? array_values(array_filter(array_map(DoiType::tryFrom(...), $journal->enabled_doi_types)))
            : [];
        $this->prefix = $journal->doi_prefix ?: null;
        $this->creationTime = DoiCreationTime::tryFrom($journal->doi_creation_time) ?? DoiCreationTime::Never;
        $this->versioned = $journal->doi_versioning;
    }

    public function has(DoiType $type): bool
    {
        return in_array($type, $this->types, true);
    }

    /** Whether suffixes are typed in by hand. Then nothing gets a DOI by itself. */
    public function isManual(): bool
    {
        return $this->journal->doi_suffix_type === 'customId';
    }

    public function usesPattern(): bool
    {
        return $this->journal->doi_suffix_type === 'customPattern';
    }

    public function pattern(DoiType $type): ?string
    {
        $setting = $type->patternSetting();

        return $setting === null ? null : ($this->journal->getAttribute($setting) ?: null);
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
