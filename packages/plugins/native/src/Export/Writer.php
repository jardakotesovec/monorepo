<?php

namespace NativeXml\Export;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Collection;
use NativeXml\Format;
use NativeXml\PluginFields;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Fields\FieldRegistry;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\ImportExport\Report;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Xml\XmlBuilder;

/** The file that is written, with what occurs in several places of the format. */
final class Writer
{
    /**
     * @param  bool  $embeds  whether the files are in it, or only their paths
     * @param  Collection<int, ContributorRole>  $contributorRoles  of the context
     * @param  User|null  $reader  who gets the file. Null for a command on the server
     */
    public function __construct(
        public readonly XmlBuilder $xml,
        public readonly Report $report,
        public readonly Filesystem $files,
        public readonly bool $embeds,
        public readonly Collection $contributorRoles,
        private readonly PublicIdentifiers $identifiers,
        public readonly Context $context,
        private readonly ?User $reader,
    ) {}

    /** Whoever reviews a work without knowing its authors does not learn their names from the file, also as a manager. */
    public function mayHave(Submission $submission): bool
    {
        return $this->reader === null || $this->reader->accessTo($submission)->has(SubmissionPermission::ViewAuthorIdentity);
    }

    /**
     * The outermost element. Roles are numbers in this format, and another
     * installation has other numbers, so their meaning goes along.
     */
    public function openRoot(string $name): void
    {
        $this->xml->instruction(Format::ROLES, $this->contributorRoles
            ->map(fn (ContributorRole $role) => "$role->id={$role->contributor_role_identifier->value}")->implode(' '));
        $this->xml->open($name, [
            'xmlns' => Format::NAMESPACE,
            'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
            'xsi:schemaLocation' => Format::NAMESPACE.' '.Format::SCHEMA,
        ]);
    }

    /**
     * The numbers and names of something. Its number is for reference within the
     * file and means nothing elsewhere.
     */
    public function identifiers(int $id, ?string $publisherId = null, ?Doi $doi = null): void
    {
        $this->xml->leaf('id', $id, ['type' => 'internal', 'advice' => 'ignore']);
        $this->publicIdentifiers($publisherId, $doi);
    }

    public function publicIdentifiers(?string $publisherId, ?Doi $doi = null): void
    {
        $this->xml->leaf('id', $publisherId, ['type' => 'public', 'advice' => 'update']);
        $this->xml->leaf('id', $doi?->doi, ['type' => 'doi', 'advice' => 'update']);
    }

    /** Those beside the DOI, e.g. its URN. They follow after identifiers(). */
    public function furtherIdentifiers(Model $item): void
    {
        $fields = app(FieldRegistry::class)->for($item::class);

        foreach ($this->identifiers->of($item, $this->context) as $identifier) {
            $this->xml->leaf('id', $identifier->value, ['type' => Format::typeOf($fields[$identifier->name]), 'advice' => 'update']);
        }
    }

    /** What plugins store about it. */
    public function pluginFields(Model $item): void
    {
        app(PluginFields::class)->write($this->xml, $item, $this->reader);
    }

    /** @param resource $file */
    public function embed(mixed $file): void
    {
        $this->xml->open('embed', ['encoding' => 'base64'])->base64($file)->close();
        fclose($file);
    }
}
