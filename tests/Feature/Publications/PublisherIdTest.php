<?php

namespace Tests\Feature\Publications;

use App\Actions\Publications\CreateVersion;
use App\Jats\JatsArticle;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Publication;
use Illuminate\Http\UploadedFile;

/** What articles, galleys and issues are called in the records of the publisher. */
final class PublisherIdTest extends PublicationTestCase
{
    public function test_every_item_of_a_kind_has_its_own(): void
    {
        $this->actAs($this->manager);
        [$one, $two] = [$this->submission()->currentPublication, $this->submission()->currentPublication];
        $send = fn (Publication $publication, ?string $id) => $this->patchJson($this->toPublication($publication), ['publisherId' => $id]);

        // Only digits and a "/" are fine, it is in no address.
        $send($one, '12/3')->assertOk()->assertJsonPath('data.publisherId', '12/3');
        $send($two, '12/3')->assertJsonValidationErrors(['publisherId' => "'12/3' already exists"]);
        $this->assertStringContainsString('<article-id pub-id-type="publisher-id">12/3</article-id>', app(JatsArticle::class)->compose($one->fresh()));

        // Galleys may have the one of an article, and the other way round.
        $galley = Galley::factory()->for($one)->create();
        $toGalley = $this->toPublication($one, "galleys/$galley->id");
        $this->patchJson($toGalley, ['publisherId' => '12/3'])->assertOk();
        $this->patchJson($toGalley, ['publisherId' => '12/3', 'label' => 'Again'])->assertOk();
        $this->postJson($this->toPublication($two, 'galleys'), ['label' => 'PDF', 'locale' => 'en', 'publisherId' => '12/3'])->assertJsonValidationErrors('publisherId');

        // A new version has the same, and can be saved with them.
        $version = app(CreateVersion::class)->handle($one->fresh(), null, false, $this->manager);
        $send($version, '12/3')->assertOk();
        $copy = $version->galleys()->sole();
        $this->patchJson($this->toPublication($version, "galleys/$copy->id"), ['publisherId' => '12/3'])->assertOk();
        $this->patchJson($this->toPublication($version, "galleys/$copy->id"), ['publisherId' => ''])->assertOk()->assertJsonPath('data.publisherId', null);

        $send($two, 'other')->assertOk();
        $send($two, null)->assertOk()->assertJsonPath('data.publisherId', null);
    }

    public function test_issues_and_their_galleys(): void
    {
        $this->actAs($this->manager);
        [$one, $two] = [Issue::factory()->for($this->journal)->create(), Issue::factory()->for($this->journal)->create()];

        $this->patchJson("$this->url/issues/$one->id", ['publisherId' => 'i1'])->assertOk()->assertJsonPath('data.publisherId', 'i1');
        $this->patchJson("$this->url/issues/$one->id", ['publisherId' => 'i1'])->assertOk();
        $this->patchJson("$this->url/issues/$two->id", ['publisherId' => 'i1'])->assertJsonValidationErrors('publisherId');

        $add = fn (Issue $issue) => $this->postJson("$this->url/issues/$issue->id/galleys", ['label' => 'PDF', 'locale' => 'en', 'publisherId' => 'g1',
            'uploadId' => $this->postJson("$this->url/uploads", ['file' => UploadedFile::fake()->create('a.pdf', 5)])->json('data.id')]);
        $add($one)->assertCreated()->assertJsonPath('data.publisherId', 'g1');
        $add($two)->assertJsonValidationErrors('publisherId');
    }
}
