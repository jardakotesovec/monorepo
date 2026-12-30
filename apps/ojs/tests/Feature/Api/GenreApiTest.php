<?php

namespace Tests\Feature\Api;

use Laravel\Sanctum\Sanctum;
use Pkp\Core\Enums\Role;
use Pkp\Core\Installation\DefaultText;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class GenreApiTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->journal = Journal::factory()->create();
        $this->url = "/api/v2/journals/{$this->journal->path}/genres";
        Sanctum::actingAs($this->userWithRole(Role::Manager, $this->journal));
    }

    public function test_a_genre_is_added_at_the_end_and_changed(): void
    {
        $first = $this->genre(['seq' => 4]);

        $id = $this->postJson($this->url, ['name' => ['en' => 'Video'], 'category' => 'supplementary', 'key' => 'my-video', 'isSupplementary' => true])
            ->assertCreated()->assertJson(['data' => ['key' => 'my-video', 'isDefault' => false, 'category' => 'supplementary', 'isSupplementary' => true, 'isDependent' => false, 'isEnabled' => true]])
            ->json('data.id');

        $this->assertSame([$first->id, $id], $this->getJson($this->url)->assertOk()->json('data.*.id'));

        $this->patchJson("$this->url/$id", ['name' => ['fr_CA' => 'Vidéo'], 'isRequired' => true, 'key' => 'other'])->assertOk()
            ->assertJsonPath('data.name', ['en' => 'Video', 'fr_CA' => 'Vidéo'])->assertJsonPath('data.isRequired', true)->assertJsonPath('data.key', 'other');
    }

    public function test_validation(): void
    {
        $this->genre(['entry_key' => 'taken']);
        $default = $this->genre(['entry_key' => 'SUBMISSION']);

        $this->postJson($this->url, [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'category']);
        $this->postJson($this->url, ['name' => ['en' => 'x'], 'category' => 'document', 'key' => 'taken'])->assertUnprocessable()->assertJsonValidationErrors('key');
        $this->postJson($this->url, ['name' => ['en' => 'x'], 'category' => 'document', 'key' => 'a b'])->assertUnprocessable()->assertJsonValidationErrors('key');
        $this->patchJson("$this->url/$default->id", ['key' => 'other'])->assertUnprocessable()->assertJsonValidationErrors('key');
    }

    public function test_who_works_with_files_reads_them_and_managers_change_them(): void
    {
        $genre = $this->genre();
        Sanctum::actingAs($this->userWithRole(Role::Author, $this->journal));

        $this->getJson($this->url)->assertOk()->assertJsonPath('data.0.can', ['update' => false, 'delete' => false]);
        $this->postJson($this->url, [])->assertForbidden();
        $this->patchJson("$this->url/$genre->id", [])->assertForbidden();
        $this->deleteJson("$this->url/$genre->id")->assertForbidden();
        $this->putJson("$this->url/order", [])->assertForbidden();
        $this->postJson("$this->url/restoreDefaults")->assertForbidden();

        foreach ([Role::Reader, Role::SubscriptionManager] as $role) {
            Sanctum::actingAs($this->userWithRole($role, $this->journal));
            $this->getJson($this->url)->assertForbidden();
            $this->getJson("$this->url/$genre->id")->assertForbidden();
        }
    }

    public function test_genres_of_other_journals_are_not_found(): void
    {
        $foreign = Genre::factory()->create();

        $this->getJson("$this->url/$foreign->id")->assertNotFound();
        $this->deleteJson("$this->url/$foreign->id")->assertNotFound();
        $this->putJson("$this->url/order", ['genreIds' => [$foreign->id]])->assertConflict()->assertJsonPath('code', 'list_changed');
    }

    public function test_a_genre_in_use_cannot_be_deleted(): void
    {
        [$used, $unused] = [$this->genre(), $this->genre()];
        SubmissionFile::factory()->create(['genre_id' => $used->id, 'submission_id' => Submission::factory()->create(['context_id' => $this->journal->id])->id]);

        $this->deleteJson("$this->url/$used->id")->assertConflict()->assertJsonPath('code', 'genre_in_use');
        $this->deleteJson("$this->url/$unused->id")->assertNoContent();
        $this->assertSame([$used->id], $this->getJson($this->url)->json('data.*.id'));
    }

    public function test_the_key_of_a_deleted_genre_is_free_unless_it_can_come_back(): void
    {
        $own = $this->genre(['entry_key' => 'survey']);
        $default = $this->genre(['entry_key' => 'DATASET']);
        $this->genre(['entry_key' => 'earlier', 'enabled' => false]);
        $this->deleteJson("$this->url/$own->id")->assertNoContent();
        $this->deleteJson("$this->url/$default->id")->assertNoContent();

        $this->assertNull($own->fresh());
        $this->assertFalse((bool) $default->fresh()->enabled);
        foreach (['survey', 'earlier'] as $key) {
            $this->postJson($this->url, ['name' => ['en' => 'x'], 'category' => 'document', 'key' => $key])->assertCreated();
        }
        $this->postJson($this->url, ['name' => ['en' => 'x'], 'category' => 'document', 'key' => 'DATASET'])->assertUnprocessable()->assertJsonValidationErrors('key');
        $this->postJson($this->url, ['name' => ['en' => '  '], 'category' => 'document'])->assertUnprocessable()->assertJsonValidationErrors('name.en');
    }

    public function test_the_order(): void
    {
        [$a, $b, $c] = [$this->genre(), $this->genre(), $this->genre()];

        $this->putJson("$this->url/order", ['genreIds' => [$c->id, $a->id]])->assertNoContent();

        $this->assertSame([$c->id, $a->id, $b->id], $this->getJson($this->url)->json('data.*.id'));
    }

    public function test_the_defaults_come_back_and_own_genres_stay(): void
    {
        $changed = $this->genre(['entry_key' => 'SUBMISSION', 'name' => ['en' => 'Renamed'], 'enabled' => false, 'dependent' => true]);
        $own = $this->genre(['entry_key' => 'own']);

        $genres = $this->postJson("$this->url/restoreDefaults")->assertOk()->json('data');

        $this->assertSame([...array_keys(DefaultText::data('genres')), 'own'], array_column($genres, 'key'));
        $changed->refresh();
        $this->assertSame([true, false], [(bool) $changed->enabled, (bool) $changed->dependent]);
        $this->assertSame('Article Text', $changed->name->in('en'));
        $this->assertNotNull($own->fresh());
    }

    /** @param array<string, mixed> $attributes */
    private function genre(array $attributes = []): Genre
    {
        return Genre::factory()->create(['context_id' => $this->journal->id, ...$attributes]);
    }
}
