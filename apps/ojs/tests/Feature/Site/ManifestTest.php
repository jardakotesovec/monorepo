<?php

namespace Tests\Feature\Site;

use Pkp\Core\Models\Context as Journal;

/** The pages for the programs of LOCKSS and CLOCKSS. */
final class ManifestTest extends PageTestCase
{
    public function test_lists_the_issues_of_a_year_and_gives_the_permission(): void
    {
        $this->journal->update(['enable_lockss' => true, 'enable_clockss' => true, 'online_issn' => '2049-3630', 'license_terms' => ['en' => '<p>Free to <em>read</em></p>']]);
        $new = $this->issue();
        $old = $this->issue(['year' => 2019, 'volume' => 1]);
        $future = $this->issue(['published' => false, 'year' => 2026]);

        $this->visit('/physics/en/gateway/lockss')->assertOk()
            ->assertSee('<h1', false)
            ->assertSeeText('LOCKSS Publisher Manifest')
            ->assertSeeText('LOCKSS system has permission to collect, preserve, and serve this Archival Unit.')
            ->assertSee("http://localhost/physics/en/issue/view/$new->id\"", false)
            ->assertDontSee("issue/view/$old->id\"", false)
            ->assertDontSee("issue/view/$future->id\"", false)
            ->assertSee('gateway/lockss?year=2019', false)
            ->assertSeeText('2049-3630')
            ->assertSee('Free to <em>read</em>', false);

        foreach (['2019' => $old, '2019x' => $old, '1999' => $new, 'x' => $new] as $year => $issue) {
            $this->visit("/physics/en/gateway/clockss?year=$year")->assertOk()
                ->assertSeeText('CLOCKSS system has permission to ingest, preserve, and serve this Archival Unit.')
                ->assertSee("issue/view/$issue->id\"", false);
        }

        // In all languages the same, for the programs.
        $this->visit('/physics/fr_CA/gateway/lockss')->assertSee('<div class="html-text" lang="en" dir="ltr">', false)
            ->assertSeeText('LOCKSS system has permission to collect, preserve, and serve this Archival Unit.');
    }

    public function test_moves_between_the_years_that_have_issues(): void
    {
        $this->journal->update(['enable_lockss' => true]);
        $years = fn (string $query = '') => preg_replace('/\s+/', ' ', strip_tags(
            (string) preg_replace(['/^.*?<h2>/s', '/<ul>.*$/s', '/<a [^>]*year=(\d+)[^>]*>/'], ['', '', '[$1] '], $this->visit("/physics/en/gateway/lockss$query")->assertOk()->getContent()),
        ));

        $this->assertSame('Archive of Published Issues: &lt;&lt; Previous | Next &gt;&gt; ', $years());

        foreach ([2011, 2015, 2014] as $year) {
            $this->issue(['year' => $year]);
        }

        $this->assertSame('Archive of Published Issues: 2015 &lt;&lt; Previous | [2014] Next &gt;&gt; ', $years());
        $this->assertSame('Archive of Published Issues: 2014 [2015] &lt;&lt; Previous | [2011] Next &gt;&gt; ', $years('?year=2014'));
        $this->assertSame('Archive of Published Issues: 2011 [2014] &lt;&lt; Previous | Next &gt;&gt; ', $years('?year=2011'));
    }

    public function test_the_metadata_follow_the_settings(): void
    {
        $this->journal->update(['enable_lockss' => true, 'copyright_notice' => ['en' => 'I agree']]);
        $this->visit('/physics/en/gateway/lockss')->assertDontSeeText('Copyright')->assertDontSeeText('Rights')
            ->assertDontSee('<dt>Publisher</dt>', false)->assertDontSee('<dt>ISSN</dt>', false)->assertDontSee('<dt>Description</dt>', false);

        $this->journal->update(['publisher_institution' => 'Coastal House', 'print_issn' => '0378-5955', 'search_description' => ['en' => 'About coasts']]);
        $this->visit('/physics/en/gateway/lockss')->assertSeeInOrder(['Journal URL', 'Coastal House', 'About coasts', '0378-5955', 'English (en)']);
        $this->visit('/physics/fr_CA/gateway/lockss')->assertSeeInOrder(['/physics/fr_CA</a>', 'Anglais (en)', 'Français (Canada) (fr_CA)'], false);
    }

    public function test_leads_home_in_a_journal_that_does_not_take_part(): void
    {
        $this->journal->update(['enable_clockss' => true]);

        $this->visit('/physics/en/gateway/lockss')->assertRedirect('/physics/en');
        $this->visit('/physics/en/gateway/clockss')->assertOk()->assertSeeText('Archive of Published Issues');
        $this->visit('/physics/en/gateway/other')->assertNotFound();
        $this->visit('/physics/en/gateway')->assertRedirect('/physics/en');
    }

    public function test_the_site_lists_the_journals(): void
    {
        $this->journal->update(['enable_lockss' => true]);
        Journal::factory()->create(['path' => 'closed', 'enabled' => false, 'enable_lockss' => true]);
        Journal::factory()->create(['path' => 'botany', 'enabled' => true]);

        $this->visit('/index/gateway/lockss')->assertOk()->assertSee('/physics/en/gateway/lockss"', false)
            ->assertSeeText('Open Journal Systems was developed by the Public Knowledge Project.')
            ->assertDontSee('/closed/', false)->assertDontSee('botany/gateway', false);
        $this->visit('/index/gateway/clockss')->assertOk()->assertDontSee('physics/en/gateway', false);
    }

    public function test_a_journal_for_readers_who_sign_in_stays_closed(): void
    {
        $this->journal->update(['enable_lockss' => true, 'restrict_site_access' => true]);

        $this->visit('/physics/en/gateway/lockss')->assertRedirectContains('/login');
    }
}
