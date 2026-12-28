<?php

namespace NativeXml\Export;

use App\Access\SubmissionPermission;
use App\Identifiers\PublicIdentifiers;
use App\ImportExport\Report;
use App\Models\ContributorRole;
use App\Models\Doi;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Model;
use App\Models\Publication;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Xml\XmlBuilder;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Collection;
use NativeXml\Format;
use NativeXml\PluginFields;

/** The file that is written, with what occurs in several places of the format. */
final class Writer
{
    /**
     * @param  bool  $embeds  whether the files are in it, or only their paths
     * @param  Collection<int, ContributorRole>  $contributorRoles  of the journal
     * @param  User|null  $reader  who gets the file. Null for a command on the server
     */
    public function __construct(
        public readonly XmlBuilder $xml,
        public readonly Report $report,
        public readonly Filesystem $files,
        public readonly bool $embeds,
        public readonly Collection $contributorRoles,
        private readonly PublicIdentifiers $identifiers,
        private readonly Journal $journal,
        private readonly ?User $reader,
    ) {}

    /** Whoever reviews an article without knowing its authors does not learn their names from the file, also as a manager. */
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
    public function furtherIdentifiers(Publication|Galley|SubmissionFile|Issue $item): void
    {
        foreach ($this->identifiers->of($item, $this->journal) as $identifier) {
            $this->xml->leaf('id', $identifier->value, ['type' => $identifier->name, 'advice' => 'update']);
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

    /**
     * What readers know an issue by.
     *
     * @param  Issue|null  $issue  null to say that there is none
     */
    public function issueIdentification(?Issue $issue): void
    {
        $this->xml->open('issue_identification');

        if ($issue !== null) {
            // Without any of these it could not be found again.
            $isHidden = ! ($issue->show_volume || $issue->show_number || $issue->show_year || $issue->show_title);
            $this->xml->leaf('volume', $issue->show_volume || $isHidden ? $issue->volume : null);
            $this->xml->leaf('number', $issue->show_number || $isHidden ? $issue->number : null);
            $this->xml->leaf('year', $issue->show_year || $isHidden ? $issue->year : null);

            if ($issue->show_title || $isHidden) {
                $this->xml->localized('title', $issue->title);
            }
        }

        $this->xml->close();
    }

    /**
     * @param  array<string, array{uploadName: string, altText?: string|null}>  $covers  by language
     * @param  string  $directory  on the public disk
     * @param  string  $missing  text for one whose file is not there, about the thing with this $id
     */
    public function covers(array $covers, Filesystem $disk, string $directory, string $missing, int $id, string $place): void
    {
        $there = [];

        foreach ($covers as $locale => $cover) {
            $path = "$directory/{$cover['uploadName']}";

            $disk->exists($path)
                ? $there[$locale] = $cover
                : $this->report->warning(__($missing, ['id' => $id, 'path' => $path]), $place);
        }

        if ($there === []) {
            return;
        }

        $this->xml->open('covers');

        foreach ($there as $locale => $cover) {
            $this->xml->open('cover', ['locale' => $locale]);
            $this->xml->leaf('cover_image', $cover['uploadName']);
            $this->xml->required('cover_image_alt_text', $cover['altText'] ?? '');
            $this->embed($disk->readStream("$directory/{$cover['uploadName']}"));
            $this->xml->close();
        }

        $this->xml->close();
    }
}
