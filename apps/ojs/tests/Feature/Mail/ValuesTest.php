<?php

namespace Tests\Feature\Mail;

use Pkp\Core\Enums\ReviewFormElementType;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewFormElement;
use Tests\RefreshDatabase;
use Tests\TestCase;

/** What the models offer to the texts of emails. */
final class ValuesTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_title(): void
    {
        $publication = Publication::factory()->create([
            'prefix' => ['en' => 'The <b>'], 'title' => ['en' => 'end', 'fr_CA' => 'Fin?'], 'subtitle' => ['en' => 'a story', 'fr_CA' => 'conte'],
        ]);

        $this->assertSame('The &lt;b&gt; end: a story', $publication->fullTitle('en'));
        $this->assertSame('Fin? conte', $publication->fullTitle('fr_CA'));
    }

    public function test_short_authors(): void
    {
        $publication = Publication::factory()->create();
        $this->assertSame('', $publication->load('contributors')->authorsShort());

        Contributor::factory()->create(['publication_id' => $publication->id, 'family_name' => ['en' => 'Silva'], 'seq' => 0]);
        $this->assertSame('Silva', $publication->load('contributors')->authorsShort());

        Contributor::factory()->create(['publication_id' => $publication->id, 'seq' => 1]);
        $this->assertSame(__('submission.shortAuthor', ['author' => 'Silva']), $publication->load('contributors')->authorsShort());
    }

    public function test_answers_refer_to_options_by_position_or_by_key(): void
    {
        $options = ['possible_responses' => ['en' => [1 => 'Yes', 3 => 'No', 4 => 'Maybe']]];

        $boxes = ReviewFormElement::factory()->create([...$options, 'element_type' => ReviewFormElementType::Checkboxes]);
        $this->assertSame(['Yes', 'Maybe'], $boxes->chosen([0, 2]));

        $dropdown = ReviewFormElement::factory()->create([...$options, 'element_type' => ReviewFormElementType::Dropdown]);
        $this->assertSame(['No'], $dropdown->chosen(3));
        $this->assertSame([], $dropdown->chosen(null));
    }
}
