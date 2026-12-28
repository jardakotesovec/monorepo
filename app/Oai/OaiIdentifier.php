<?php

namespace App\Oai;

use App\Enums\VersionStage;
use App\Models\Publication;

/**
 * Name of a record: "oai:example.org:article/12" is the current version of an
 * article, "oai:example.org:article/12/version/VoR/1" an earlier one.
 */
final readonly class OaiIdentifier
{
    public function __construct(public int $submissionId, public ?VersionStage $stage = null, public ?int $major = null) {}

    public static function current(int $submissionId): self
    {
        return new self($submissionId);
    }

    /** @return self|null null if the version has no number */
    public static function ofVersion(Publication $publication): ?self
    {
        return $publication->version_stage === null || $publication->version_major === null
            ? null
            : new self($publication->submission_id, $publication->version_stage, $publication->version_major);
    }

    public static function parse(string $identifier): ?self
    {
        $prefix = preg_quote(self::prefix(), '~');

        if (preg_match("~^$prefix(0|[1-9]\d{0,17})(?:/version/(AO|PMUR|VoR)/(\d{1,9}))?$~D", $identifier, $parts) !== 1) {
            return null;
        }

        return new self((int) $parts[1], isset($parts[2]) ? VersionStage::from($parts[2]) : null, isset($parts[3]) ? (int) $parts[3] : null);
    }

    public function __toString(): string
    {
        return self::prefix().$this->submissionId.($this->stage === null ? '' : "/version/{$this->stage->value}/$this->major");
    }

    private static function prefix(): string
    {
        return 'oai:'.config('ojs.oai.repository_id').':article/';
    }
}
