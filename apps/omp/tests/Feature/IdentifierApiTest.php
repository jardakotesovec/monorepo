<?php

namespace Tests\Feature;

use App\Identifiers\KindsOfPresses;
use App\Models\Chapter;
use App\Models\PublicationFormat;
use Pkp\Core\Extensions\Contracts\PublicIdentifier;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Fields\Field;
use Pkp\Core\Fields\FieldRegistry;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Identifiers\Pattern;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Tests\TestCase;

/** Identifiers of plugins for a book and what belongs to it. */
final class IdentifierApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $shelfMark = new class implements PublicIdentifier
        {
            public function name(): string
            {
                return 'shelf_mark';
            }

            public function title(): string
            {
                return 'Shelf mark';
            }

            public function kinds(Press $press): array
            {
                return [IdentifiedKind::WORK, KindsOfPresses::CHAPTER, IdentifiedKind::REPRESENTATION, IdentifiedKind::FILE];
            }

            public function make(Model $item, Press $press): string
            {
                return Pattern::fill($item instanceof SubmissionFile ? '%m.s%s' : ($item instanceof Chapter ? '%m.c%c' : '%m'), $item, $press);
            }

            public function isManual(Press $press): bool
            {
                return true;
            }

            public function completion(Press $press): ?string
            {
                return null;
            }

            public function complete(string $value, Press $press): string
            {
                return $value;
            }

            public function problem(string $value, Press $press): ?string
            {
                return $value === '' ? 'It is empty.' : null;
            }

            public function url(string $value, Press $press): ?string
            {
                return null;
            }
        };
        $this->app->instance($shelfMark::class, $shelfMark);
        app(Extensions::class)->add(PublicIdentifier::class, $shelfMark::class);

        foreach ([Publication::class, Chapter::class, PublicationFormat::class, SubmissionFile::class] as $model) {
            app(FieldRegistry::class)->add($model, Field::string('shelf_mark')->readOnly());
        }
    }

    public function test_everything_that_a_book_consists_of_can_have_one(): void
    {
        $chapter = $this->addChapter('Moss in spring');
        $format = $this->addFormat('PDF');
        $this->as($this->manager);
        $file = $this->addFile('galley', 'Moss.pdf', ['publicationFormatId' => $format->id]);
        $this->getJson($this->url('identifiers'))->assertOk()->assertJsonPath('data.0.kinds', ['publication', 'chapter', 'representation', 'file']);

        foreach (["publication/{$this->publication()->id}", "chapter/$chapter->id", "representation/$format->id", "file/$file"] as $position => $item) {
            $this->putJson($this->url("identifiers/$item/shelf_mark"), ['value' => "QK-$position"])->assertOk();
            $this->getJson($this->url("identifiers/$item"))->assertOk()->assertJsonPath('data.0.value', "QK-$position")->assertJsonPath('data.0.can.update', true);
            // Whatever has it, nothing else gets the same.
            $this->putJson($this->url("identifiers/$item/shelf_mark"), ['value' => 'qk-'.($position === 0 ? 0 : $position - 1)])->assertStatus($position === 0 ? 200 : 409);
        }

        $this->assertSame('QK-1', $chapter->refresh()->getAttribute('shelf_mark'));
        $this->deleteJson($this->url('identifiers/shelf_mark'))->assertNoContent();
        $this->assertNull($chapter->refresh()->getAttribute('shelf_mark'));
        $this->assertNull(SubmissionFile::findOrFail($file)->getAttribute('shelf_mark'));

        $this->postJson($this->url("identifiers/chapter/$chapter->id/shelf_mark/assign"))->assertOk()->assertJsonPath('data.value', "{$this->submission->id}.c$chapter->id");
        $this->postJson($this->url("identifiers/file/$file/shelf_mark/assign"))->assertOk()->assertJsonPath('data.value', "{$this->submission->id}.s$file");
        $this->getJson($this->url('identifiers/issue/1'))->assertNotFound();
    }

    /** Also if only chapters can have one, or files. */
    public function test_their_page_is_a_feature_of_a_press_that_uses_one(): void
    {
        $this->as($this->manager)->getJson($this->url('me'))->assertOk()->assertJsonPath('data.context.features.identifiers', true);
    }

    public function test_only_the_editorial_team_of_the_book_sets_them(): void
    {
        $chapter = $this->addChapter('Moss in spring');
        $address = $this->url("identifiers/chapter/$chapter->id");

        $this->as($this->author)->putJson("$address/shelf_mark", ['value' => 'QK-1'])->assertForbidden();
        $this->as($this->editor)->putJson("$address/shelf_mark", ['value' => 'QK-1'])->assertOk();
        $this->deleteJson($this->url('identifiers/shelf_mark'))->assertForbidden();
        $stranger = $this->person('Sam', 'Outsider', 'sectionEditor');
        $this->as($stranger)->getJson($address)->assertForbidden();
        $this->putJson("$address/shelf_mark", ['value' => 'QK-2'])->assertForbidden();
    }
}
