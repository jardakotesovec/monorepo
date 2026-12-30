<?php

namespace Tests\Feature\Plugins;

use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionMetric;
use Tests\Feature\Site\PageTestCase;

final class RecommendationsTest extends PageTestCase
{
    public function test_others_by_the_same_authors_with_the_most_read_first(): void
    {
        $article = $this->by('Lise', 'Meitner', ['title' => ['en' => 'This one']], 'https://orcid.org/0000-0002-1825-0097');
        $this->by('Lise', 'Meitner', ['title' => ['en' => 'Hardly read']]);
        $popular = $this->by('L.', 'M.', ['title' => ['en' => 'Much read']], 'https://orcid.org/0000-0002-1825-0097');
        SubmissionMetric::factory()->for($popular->submission)->create(['metric' => 100]);
        $this->by('Otto', 'Meitner', ['title' => ['en' => 'By the brother']]);
        $this->by('Lise', 'Meitner', ['title' => ['en' => 'Not published'], 'status' => PublicationStatus::Queued]);
        $this->by('Lise', 'Meitner', ['title' => ['en' => 'Elsewhere']], journal: Journal::factory()->create());
        $url = "/physics/article/view/$article->submission_id";

        $this->visit($url)->assertOk()->assertDontSee('Much read');
        $this->enablePlugin('recommend-by-author', $this->journal);
        $this->visit($url)->assertOk()->assertSeeInOrder([__('plugins.generic.recommendByAuthor.heading'), 'Much read', 'Hardly read'])
            ->assertDontSee('By the brother')->assertDontSee('Not published')->assertDontSee('Elsewhere');
    }

    public function test_others_with_the_same_keywords_with_the_nearest_first(): void
    {
        $this->enablePlugin('recommend-by-similarity', $this->journal);
        $article = $this->article(['title' => ['en' => 'This one'], 'keywords' => ['en' => ['atoms', 'salt'], 'fr_CA' => ['sel']]]);
        $this->article(['title' => ['en' => 'One in common'], 'keywords' => ['en' => ['salt']]]);
        $this->article(['title' => ['en' => 'Two in common'], 'keywords' => ['en' => ['salt', 'atoms']], 'date_published' => now()->subYear()]);
        $this->article(['title' => ['en' => 'Nothing in common'], 'keywords' => ['en' => ['pepper']]]);
        $lonely = $this->article();
        $url = "/physics/article/view/$article->submission_id";

        $this->visit($url)->assertOk()->assertSeeInOrder([__('plugins.generic.recommendBySimilarity.heading'), 'Two in common', 'One in common'])->assertDontSee('Nothing in common');
        $this->visit("$url?articlesBySimilarityPage=2")->assertOk()->assertDontSee('One in common');
        $this->visit("/physics/article/view/$lonely->submission_id")->assertOk()->assertDontSee(__('plugins.generic.recommendBySimilarity.heading'));
    }

    /** @param array<string, mixed> $attributes */
    private function by(string $given, string $family, array $attributes, ?string $orcid = null, ?Journal $journal = null): Publication
    {
        $article = $this->article($attributes, $journal);
        Contributor::factory()->for($article)->create(['given_name' => ['en' => $given], 'family_name' => ['en' => $family], 'orcid' => $orcid]);

        return $article;
    }
}
