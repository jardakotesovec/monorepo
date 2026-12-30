<?php

namespace Tests\Feature;

use Pkp\Core\Enums\MetadataRequirement;
use Pkp\Core\Enums\PublicationStatus;
use Tests\TestCase;

/** A press can take the subjects of its books from Thema. */
final class ThemaTest extends TestCase
{
    private const array BOTANY = ['name' => 'Botany and plant sciences', 'source' => 'thema', 'identifier' => 'PST'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->press->update(['subjects' => MetadataRequirement::Enabled]);
        $this->publication()->update(['subjects' => ['en' => [['name' => 'Botany of moss']]], 'status' => PublicationStatus::Published]);
        $this->as($this->manager);
    }

    public function test_the_subjects_of_thema_are_offered_beside_those_of_other_books_or_alone(): void
    {
        $suggest = fn (string $query) => array_column($this->getJson($this->url("termSuggestions?$query"))->assertOk()->json('data'), 'name');
        $this->assertSame(['Botany of moss'], $suggest('vocabulary=subjects&search=botany'));

        $this->press->update(['thema' => MetadataRequirement::Enabled]);
        $this->assertSame(['Botany of moss', 'Botany and plant sciences'], array_slice($suggest('vocabulary=subjects&search=botany'), 0, 2));
        $this->assertSame([], $suggest('vocabulary=keywords&search=botany'));
        $this->getJson($this->url('termSuggestions?vocabulary=subjects&search=pst'))->assertOk()->assertJsonPath('data.0', self::BOTANY);

        // Thema has another version from time to time, without some subjects.
        $this->publication()->update(['subjects' => ['en' => [self::BOTANY, ['name' => 'Old botany', 'source' => 'thema', 'identifier' => 'PSTX']]]]);
        $this->assertNotContains('Old botany', $suggest('vocabulary=subjects&search=botany'));
        $this->assertContains('Botany and plant sciences', $suggest('vocabulary=subjects&search=botany'));

        $this->press->update(['thema' => MetadataRequirement::Required]);
        $this->assertNotContains('Botany of moss', $suggest('vocabulary=subjects&search=botany'));
        $this->assertContains('Botanique', array_map(fn (string $name) => strtok($name, ' '), $suggest('vocabulary=subjects&search=pst&locale=fr')));
    }

    public function test_mistakes_are_found_when_subjects_are_saved(): void
    {
        $save = fn (array ...$terms) => $this->patchJson($this->toPublication(), ['subjects' => ['en' => $terms]]);
        $save(['name' => 'Moss', 'source' => 'thema', 'identifier' => 'MOSS'])->assertOk();
        $this->publication()->update(['subjects' => ['en' => []]]);

        $this->press->update(['thema' => MetadataRequirement::Enabled]);
        $this->getJson($this->toPublication())->assertOk()->assertJsonPath('data.requirements.thema', 'enabled');
        $save(self::BOTANY, ['name' => 'Moss'])->assertOk();
        $save(['name' => 'Moss', 'source' => 'thema', 'identifier' => 'MOSS'])->assertJsonValidationErrors(['subjects.en' => 'MOSS is not a Thema subject category']);
        $save(self::BOTANY, ['name' => 'Science', 'source' => 'thema', 'identifier' => 'PS'])->assertJsonValidationErrors(['subjects.en' => 'PS and PST']);

        $this->press->update(['thema' => MetadataRequirement::Required]);
        $save(self::BOTANY, ['name' => 'Moss'], ['name' => 'Fern'])->assertJsonValidationErrors(['subjects.en' => 'Moss, Fern']);
        // What was there before keeps nobody from changing something else.
        $this->patchJson($this->toPublication(), ['title' => ['en' => 'On green moss']])->assertOk();
    }

    public function test_a_draft_is_not_submitted_with_mistakes(): void
    {
        $this->press->update(['thema' => MetadataRequirement::Required]);
        $this->submission->update(['submission_progress' => 'start']);
        $this->submission->stageAssignments()->update(['can_change_metadata' => true]);
        $this->publication()->update(['status' => PublicationStatus::Queued]);
        $problems = fn () => collect($this->as($this->author)->getJson($this->to('wizard'))->assertOk()->json('data.problems'))->where('property', 'subjects')->values()->all();

        $this->assertCount(1, $problems());
        $this->assertStringContainsString('Botany of moss', $problems()[0]['message']);
        $this->publication()->update(['subjects' => ['en' => [self::BOTANY]]]);
        $this->assertSame([], $problems());
    }
}
