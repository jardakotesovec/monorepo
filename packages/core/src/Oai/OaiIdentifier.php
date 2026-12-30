<?php

namespace Pkp\Core\Oai;

use Pkp\Core\Enums\VersionStage;

/**
 * Name of a record: "oai:example.org:preprint/12". Where earlier versions have records of their own, theirs end with the
 * version: "/version/VoR/1".
 */
final readonly class OaiIdentifier
{
    /** @param string $name see OaiNames */
    public function __construct(public string $name, public int $id, public ?VersionStage $stage = null, public ?int $major = null) {}

    public static function parse(string $identifier, string $name): ?self
    {
        $prefix = preg_quote(self::prefix($name), '~');

        if (preg_match("~^$prefix(0|[1-9]\d{0,17})(?:/version/(AO|PMUR|VoR)/(\d{1,9}))?$~D", $identifier, $parts) !== 1) {
            return null;
        }

        return new self($name, (int) $parts[1], isset($parts[2]) ? VersionStage::from($parts[2]) : null, isset($parts[3]) ? (int) $parts[3] : null);
    }

    public function __toString(): string
    {
        return self::prefix($this->name).$this->id.($this->stage === null ? '' : "/version/{$this->stage->value}/$this->major");
    }

    private static function prefix(string $name): string
    {
        return 'oai:'.config('pkp.oai.repository_id').":$name/";
    }
}
