<?php

namespace Tests\Feature\Access;

use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context as Server;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Testing\ChecksSubmissionAccess;
use Tests\TestCase;

/** Tries every address below a preprint that is not posted as each of its people, and as people who have nothing to do with it. */
final class SubmissionAccessTest extends TestCase
{
    use ChecksSubmissionAccess;

    private const array CHANGES = ['POST', 'PUT', 'PATCH', 'DELETE'];

    protected function setUp(): void
    {
        parent::setUp();
        $galley = $this->as($this->editor)->addGalley();
        $this->ids = [
            ...$this->partsOf($this->submission, $this->editor),
            'galley' => [$galley],
            'type' => ['initialDecline'],
        ];
    }

    public function test_what_each_of_them_can_read(): void
    {
        $this->assertCannot([], $this->manager, 'GET');
        $this->assertCannot([], $this->editor, 'GET');
        $this->assertCanOnly([
            'show', 'wizard', 'decisions.index', 'files.archive', 'files.content', 'files.index', 'files.show', 'funders.index', 'funders.show', 'letters', 'libraryFiles.content',
            'libraryFiles.index', 'libraryFiles.show', 'possibleDecisions.index', 'publications.citations.index', 'publications.citations.show', 'publications.contributors.index',
            'publications.contributors.show', 'publications.dataCitations.index', 'publications.dataCitations.show', 'publications.galleys.index', 'publications.galleys.show',
            'publications.show', 'taskCandidates', 'taskTemplates', 'tasks.index',
        ], $this->author, 'GET');
    }

    public function test_what_each_of_them_can_do(): void
    {
        $this->assertCannot(['tasks.messages.destroy', 'tasks.messages.store'], $this->manager, ...self::CHANGES);
        $this->assertCannot(['destroy', 'publications.destroy', 'tasks.messages.destroy'], $this->editor, ...self::CHANGES);
        // Authors change the preprint until it is posted.
        $ofAuthors = [
            'files.destroy', 'files.revisions.store', 'files.store', 'files.update', 'files.variant', 'funders.destroy', 'funders.order', 'funders.store', 'funders.update',
            'libraryFiles.store', 'publications.citations.append', 'publications.citations.destroy', 'publications.citations.order', 'publications.citations.replace',
            'publications.citations.reprocess', 'publications.citations.reprocessAll', 'publications.citations.update', 'publications.contributors.destroy',
            'publications.contributors.orcid.destroy', 'publications.contributors.orcid.request', 'publications.contributors.order', 'publications.contributors.store',
            'publications.contributors.update', 'publications.dataCitations.destroy', 'publications.dataCitations.order', 'publications.dataCitations.store',
            'publications.dataCitations.update', 'publications.galleys.destroy', 'publications.galleys.order', 'publications.galleys.store', 'publications.galleys.update',
            'publications.relation', 'publications.update', 'saveForLater', 'submit', 'tasks.store', 'update',
        ];
        $this->assertCanOnly($ofAuthors, $this->author, ...self::CHANGES);
        $this->server->update(['authors_can_post' => true]);
        $this->assertCanOnly([...$ofAuthors, 'publications.contributors.orcid.deposit', 'publications.publish', 'publications.versions.store'], $this->author, ...self::CHANGES);
    }

    public function test_others_can_neither_read_nor_do_anything(): void
    {
        foreach (['sectionEditor', 'author'] as $group) {
            $this->assertCanOnly([], $this->person('Olga', "Elsewhere $group", $group), 'GET', ...self::CHANGES);
        }

        $other = Server::factory()->create(['path' => 'alps', 'enabled' => true]);
        $this->assertCanOnly([], $this->userWithRole(Role::Manager, $other), 'GET', ...self::CHANGES);
        $this->guest();
        $this->assertSame([], $this->try(['GET', ...self::CHANGES]));
    }

    public function test_what_it_has_is_nowhere_else(): void
    {
        $other = Server::factory()->create(['path' => 'alps', 'enabled' => true]);
        $this->giveRole($this->manager, Role::Manager, $other, ['permit_settings' => true]);
        $preprint = Submission::factory()->create(['context_id' => $this->server->id]);
        $version = Publication::factory()->create(['submission_id' => $this->submission->id]);

        $this->assertNothingIsAt(['context' => $other->path], $this->manager);
        $this->assertNothingIsAt(['submission' => $preprint->id], $this->manager);
        $this->assertNothingIsAt(['submission' => $preprint->id, 'publication' => $preprint->current_publication_id], $this->manager);
        $this->assertNothingIsAt(['publication' => $version->id], $this->manager);
    }
}
