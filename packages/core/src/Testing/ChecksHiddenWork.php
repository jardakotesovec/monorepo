<?php

namespace Pkp\Core\Testing;

use Illuminate\Support\Facades\Storage;
use Pkp\Core\Actions\Publications\UnpublishPublication;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\DataCitation;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

/**
 * Looks for a work that is not online at every address, as people who have nothing to do with it. One word is in all that the
 * work consists of, and must not be in any answer.
 */
trait ChecksHiddenWork
{
    use FillsSearchIndex, HasPublishedWork, ListsAddresses;

    private const string SECRET = 'Kalamazoo';

    /** What a search finds the work by. Pages repeat what was searched for. */
    private const string SEARCHED = 'zymurgy';

    /** @var array<string, int|string> by the names of parameters */
    private array $ids;

    /**
     * What readers get of the work beside its page: the files, which contain the secret like their names, and what belongs to
     * this application alone.
     *
     * @return array<string, int|string> what can be in the place of a parameter
     */
    abstract private function addContent(Publication $publication): array;

    protected function setUp(): void
    {
        parent::setUp();
        $this->context->update(['enabled' => true, 'enable_public_comments' => true]);
        $this->ids = $this->idsOf($this->submission);
    }

    public function test_the_work_is_found_as_long_as_it_is_online(): void
    {
        $this->write($this->publication());
        $this->publish();
        $this->fillSearchIndex();
        $found = $this->addressesWithTheSecret(null);

        foreach ([ApplicationDefinition::current()->workPath()."/{$this->submission->id}", 'oai?verb=ListRecords&metadataPrefix=oai_dc', 'search?query='.self::SEARCHED] as $address) {
            $this->assertContains("/{$this->context->path}/$address", $found);
        }
        $this->assertTrue(array_any($found, fn (string $address) => str_contains($address, '/download/')), 'The file');
        $this->assertContains('/index/search?query='.self::SEARCHED, $found);
        $this->assertContains('/index/oai?verb=ListRecords&metadataPrefix=oai_dc', $found);
    }

    public function test_a_work_that_was_never_published(): void
    {
        $this->write($this->publication());
        $this->assertHidden();
    }

    public function test_a_work_that_was_taken_offline(): void
    {
        $this->write($this->publication());
        $this->publish();
        app(UnpublishPublication::class)->handle($this->publication(), $this->manager);
        $this->assertHidden();
    }

    /** The first version is online, and says nothing about the next one. */
    public function test_a_new_version(): void
    {
        $this->publish();
        $version = Publication::factory()->create(['submission_id' => $this->submission->id]);
        $this->write($version);
        $this->ids['publication'] = $version->id;
        // They are the same for all versions.
        Funder::query()->delete();
        $this->assertHidden();
    }

    /** Those who work in it can read it. */
    public function test_a_context_that_is_not_enabled(): void
    {
        $this->write($this->publication());
        $this->publish();
        $this->context->update(['enabled' => false]);
        $this->fillSearchIndex();
        $this->assertHiddenFrom(null, User::factory()->create()->fresh(), $this->managerElsewhere());
    }

    public function test_a_context_for_those_who_are_signed_in(): void
    {
        $this->write($this->publication());
        $this->publish();
        $this->context->update(['restrict_site_access' => true]);
        $this->fillSearchIndex();
        // Harvesters get what describes the work, but no text of it, from the address of the site.
        $this->assertSame(['/index/oai?verb=ListRecords&metadataPrefix=oai_dc'], $this->addressesWithTheSecret(null));
    }

    private function write(Publication $publication): void
    {
        $text = self::SEARCHED.' '.self::SECRET;
        $publication->update(['title' => ['en' => "On $text"], 'subtitle' => ['en' => $text], 'abstract' => ['en' => "<p>About $text.</p>"]]);
        Contributor::factory()->create(['publication_id' => $publication->id, 'family_name' => ['en' => self::SECRET]]);
        Citation::factory()->create(['publication_id' => $publication->id, 'raw_citation' => $text]);
        DataCitation::factory()->create(['publication_id' => $publication->id, 'title' => $text]);
        Funder::factory()->create(['submission_id' => $publication->submission_id, 'name' => ['en' => $text]]);
        $this->ids = [...$this->ids, ...$this->addContent($publication)];
    }

    /** @param array<string, mixed> $owner */
    private function writeFile(array $owner, string $name = self::SEARCHED.' '.self::SECRET.'.txt'): SubmissionFile
    {
        $file = SubmissionFile::factory()->create(['submission_id' => $this->submission->id, 'name' => ['en' => $name], ...$owner]);
        $file->file->update(['mimetype' => 'text/plain']);
        Storage::put($file->file->path, 'A long text about '.self::SEARCHED.' '.self::SECRET);

        return $file;
    }

    private function assertHidden(): void
    {
        $this->fillSearchIndex();
        $this->assertHiddenFrom(null, User::factory()->create()->fresh(), $this->userWithRole(Role::Author, $this->context), $this->userWithRole(Role::Reviewer, $this->context), $this->managerElsewhere());
    }

    private function assertHiddenFrom(?User ...$people): void
    {
        foreach ($people as $person) {
            $this->assertSame([], $this->addressesWithTheSecret($person));
        }
    }

    private function managerElsewhere(): User
    {
        return $this->userWithRole(Role::Manager, Context::factory()->create(['path' => 'alps', 'enabled' => true]));
    }

    /** @return list<string> */
    private function addressesWithTheSecret(?User $person): array
    {
        return array_values(array_filter($this->addressesOf($this->ids, self::SEARCHED), function (string $address) use ($person) {
            $this->asGuest();
            $person === null || $this->actingAs($person->fresh(), 'web');
            $response = str_starts_with($address, '/api/') ? $this->getJson($address) : $this->get($address);
            $this->assertLessThan(500, $response->getStatusCode(), $address);
            $content = $response->baseResponse->getContent();

            return str_contains($response->headers.($content === false ? $response->streamedContent() : $content), self::SECRET);
        }));
    }
}
