<?php

namespace Tests\Feature\Plugins;

use App\Enums\PressDecision;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\SaveContributor;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\User;
use Tests\ShelvesBooks;
use Tests\TestCase;

final class MonographReportTest extends TestCase
{
    use ShelvesBooks;

    /** As 3.6 has them, in this order: programs look for them. */
    private const array COLUMNS = [
        'ID', 'Title', 'Abstract', 'Series', 'Series Position', 'Language', 'Coverage Information', 'Rights', 'Source', 'Subjects', 'Type', 'Disciplines', 'Keywords',
        'Supporting Agencies', 'Status', 'URL', 'Online ISSN', 'Print ISSN', 'DOI', 'Categories', 'Identifiers', 'Date submitted', 'Last modified', 'First published',
    ];

    public function test_a_line_has_all_of_a_book(): void
    {
        $this->describeBook();
        $this->as($this->editor)->decide(PressDecision::SendToInternalReview)->assertCreated();
        $this->decide(DecisionType::SendToReview)->assertCreated();

        [$header, $line] = $this->rows();

        $this->assertSame([
            ...self::COLUMNS,
            'Given Name (Author 1)', 'Family Name (Author 1)', 'ORCID iD (Author 1)', 'Country (Author 1)', 'Affiliation (Author 1)', 'Email (Author 1)', 'Homepage URL (Author 1)', 'Bio Statement (e.g., department and rank) (Author 1)',
            'Given Name (Editor 1)', 'Family Name (Editor 1)', 'ORCID iD (Editor 1)', 'Email (Editor 1)',
            'Editor Decision 1 (Editor 1)', 'Date decided 1 (Editor 1)', 'Editor Decision 2 (Editor 1)', 'Date decided 2 (Editor 1)',
        ], $header);

        $row = array_combine($header, $line);
        $this->assertSame([
            'ID' => (string) $this->submission->id, 'Title' => 'The Moss & I: A story', 'Abstract' => 'On <moss>.', 'Series' => 'The Green', 'Series Position' => '3', 'Language' => 'en',
            'Coverage Information' => 'Europe', 'Rights' => '', 'Source' => '', 'Subjects' => 'Bryology', 'Type' => '', 'Disciplines' => '', 'Keywords' => 'moss, peat', 'Supporting Agencies' => '',
            'Status' => 'External Review', 'URL' => url('moss/dashboard/editorial')."?workflowSubmissionId={$this->submission->id}",
            'Online ISSN' => '0378-5955', 'Print ISSN' => '2049-3630', 'DOI' => '10.1234/moss', 'Categories' => "Biology\nPlants", 'Identifiers' => "ISBN-13 (15): 9789519854885\nISBN-13 (15): 9789519854892",
        ], array_slice($row, 0, 21));
        $this->assertSame(['Ana', 'Silva', '', 'BR', 'Moss Institute', 'ana@example.org', '', 'Likes moss.'], array_slice($line, 24, 8));
        $this->assertSame(['Edgar', 'Deskman', '', 'deskman@example.org'], array_slice($line, 32, 4));
        $this->assertNotSame('', $row['Editor Decision 1 (Editor 1)']);
        $this->assertStringStartsWith(today()->toDateString(), $row['Date decided 2 (Editor 1)']);
    }

    public function test_everybody_gets_the_books_that_they_work_with(): void
    {
        $this->book('On ferns', '2024-05-01');

        $this->assertCount(3, $this->rows());
        $this->assertSame(['ID', (string) $this->submission->id], array_column($this->rows($this->editor), 0));
        $this->as($this->author)->get($this->url('statistics/reports/books'))->assertForbidden();
        $this->assertSame('2024-05-01', array_column($this->rows(), 23, 1)['On ferns']);
    }

    /** Whoever reviews anonymously must not find the authors here. */
    public function test_authors_stay_hidden_from_a_manager_who_reviews_the_book(): void
    {
        app(SaveContributor::class)->handle($this->publication(), new Contributor, ['given_name' => ['en' => 'Ana'], 'email' => 'ana@example.org'], null);
        $this->as($this->editor)->decide(PressDecision::SendToInternalReview)->assertCreated();
        $this->assertStringContainsString('Ana', json_encode($this->rows()));

        $reviewer = $this->person('Rosalind', 'Quillfeather', 'internalReviewer');
        $this->as($this->editor);
        ReviewAssignment::query()->whereKey($this->ask($reviewer)->id)->update(['reviewer_id' => $this->manager->id]);

        $this->assertStringNotContainsString('Ana', json_encode($this->rows()));
    }

    public function test_the_number_of_queries_does_not_grow_with_the_books(): void
    {
        $this->describeBook();
        $count = function (): int {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->rows();

            return count(DB::getQueryLog());
        };
        $one = $count();
        array_map(fn (string $title) => $this->book($title, '2024-05-01', $this->category(strtolower($title))), ['Ferns', 'Lichen', 'Algae']);

        $this->assertLessThanOrEqual($one + 1, $count());
    }

    private function describeBook(): void
    {
        $publication = $this->publication();
        $series = $this->series('green', ['prefix' => ['en' => 'The'], 'online_issn' => '0378-5955', 'print_issn' => '2049-3630']);
        $publication->update([
            'series_id' => $series->id, 'series_position' => '3', 'prefix' => ['en' => 'The'], 'title' => ['en' => '<i>Moss</i> &amp; I'], 'subtitle' => ['en' => 'A story'],
            'abstract' => ['en' => '<p>On &lt;moss&gt;.</p>'], 'coverage' => ['en' => 'Europe'],
            'keywords' => ['en' => [['name' => 'moss'], ['name' => 'peat']]], 'subjects' => ['en' => [['name' => 'Bryology']]],
            'doi_id' => Doi::create(['context_id' => $this->press->id, 'doi' => '10.1234/moss'])->id,
        ]);
        $publication->categories()->attach([$this->category('biology')->id, $this->category('plants')->id]);
        app(SaveContributor::class)->handle($publication, new Contributor, [
            'given_name' => ['en' => 'Ana'], 'family_name' => ['en' => 'Silva'], 'email' => 'ana@example.org', 'country' => 'BR', 'biography' => ['en' => '<p>Likes moss.</p>'],
            'affiliations' => [['name' => ['en' => 'Moss Institute']]],
        ], null);
        $this->addFormat('PDF')->identificationCodes()->create(['code' => '15', 'value' => '9789519854885']);
        $this->addFormat('EPUB')->identificationCodes()->createMany([['code' => '15', 'value' => '9789519854892'], ['code' => '01', 'value' => '']]);
    }

    /** @return list<list<string>> */
    private function rows(?User $user = null): array
    {
        $text = $this->as($user ?? $this->manager)->get($this->url('statistics/reports/books'))->assertOk()->streamedContent();
        $file = fopen('php://memory', 'w+');
        fwrite($file, preg_replace('/^\xEF\xBB\xBF/', '', $text));
        rewind($file);

        return iterator_to_array((function () use ($file) {
            while (($row = fgetcsv($file, escape: '')) !== false) {
                yield $row;
            }
        })(), false);
    }
}
