<?php

namespace Tests\Feature\Site;

use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\AnnouncementType;
use Pkp\Core\Models\Site;

final class AnnouncementPagesTest extends PageTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->journal->update(['enable_announcements' => true, 'announcements_introduction' => ['en' => '<p>What is <b>new</b></p>']]);
    }

    public function test_the_list_has_what_is_posted_and_has_not_expired(): void
    {
        $this->visit('/physics/announcement')->assertOk()->assertSee(__('announcement.noneExist'))->assertSee('<p>What is <b>new</b></p>', false);

        $this->announcement('Older', ['date_posted' => now()->subDays(3)]);
        $newer = $this->announcement('Newer', ['date_posted' => now()->subDay(), 'date_expire' => today()]);
        $this->announcement('Expired', ['date_expire' => now()->subDays(2)]);
        $this->announcement('Later', ['date_posted' => now()->addDay()]);
        Announcement::factory()->create(['title' => ['en' => 'Of another journal']]);

        $this->visit('/physics/announcement')->assertOk()
            ->assertSeeInOrder(["http://localhost/physics/en/announcement/view/$newer->id", 'Newer', 'Older'])
            ->assertDontSee('Expired')->assertDontSee('Later')->assertDontSee('Of another journal');
        $this->visit('/physics/announcement/index')->assertOk();
    }

    public function test_a_long_list_has_pages(): void
    {
        $this->journal->update(['items_per_page' => 2]);
        foreach ([1, 2, 3] as $days) {
            $this->announcement("Of day $days", ['date_posted' => now()->subDays($days)]);
        }

        $this->visit('/physics/announcement')->assertOk()->assertDontSee('Of day 3')->assertSee('http://localhost/physics/en/announcement?page=2');
        $this->visit('/physics/announcement?page=2')->assertOk()->assertSee('Of day 3')->assertDontSee('What is');
        $this->visit('/physics/announcement?page=3')->assertNotFound();
    }

    public function test_an_announcement_has_a_page(): void
    {
        $long = $this->announcement('We <moved>', ['description_short' => ['en' => '<p>Short</p>'], 'description' => ['en' => '<p>The <i>whole</i> story</p>'], 'image' => ['uploadName' => 'house.png', 'name' => 'h.png', 'altText' => 'A house']]);
        $short = $this->announcement('Brief', ['description_short' => ['en' => '<p>Only this</p>'], 'description' => []]);

        $this->visit("/physics/announcement/view/$long->id")->assertOk()
            ->assertSee('We &lt;moved&gt;', false)
            ->assertSee('<p>The <i>whole</i> story</p>', false)
            ->assertSee('<meta name="description" content="Short">', false)
            ->assertSee("journals/{$this->journal->id}/announcements/house.png")
            ->assertSee('alt="A house"', false)
            ->assertSee('<time datetime="'.today()->toDateString().'"', false);
        $this->visit("/physics/announcement/view/$short->id")->assertOk()->assertSee('<p>Only this</p>', false);

        $short->update(['type_id' => AnnouncementType::factory()->for($this->journal)->create(['name' => ['en' => 'Calls & Prizes']])->id]);
        foreach (['', "/view/$short->id"] as $page) {
            $this->visit("/physics/announcement$page")->assertOk()->assertSeeInOrder(['</time>', 'Calls &amp; Prizes'], false);
        }

        // Managers who may not change the website may write announcements.
        $long->update(['description' => ['en' => '<p onclick="a()">Text<script>alert(1)</script></p>']]);
        $this->visit("/physics/announcement/view/$long->id")->assertOk()->assertSee('<p>Text</p>', false);
    }

    public function test_what_is_not_public_is_only_for_those_who_wrote_it(): void
    {
        $later = $this->announcement('Later', ['date_posted' => now()->addDay()]);
        $expired = $this->announcement('Expired', ['date_expire' => now()->subDays(2)]);
        $foreign = Announcement::factory()->create();
        $manager = $this->userWithRole(Role::Manager, $this->journal);

        $this->visit("/physics/announcement/view/$later->id")->assertNotFound();
        $this->visit("/physics/announcement/view/$expired->id")->assertRedirect('http://localhost/physics/en/announcement');
        $this->visit("/physics/announcement/view/$later->id", $this->userWithRole(Role::Author, $this->journal))->assertNotFound();
        $this->visit("/physics/announcement/view/$later->id", $manager)->assertOk()->assertSee('noindex');
        $this->visit("/physics/announcement/view/$expired->id", $manager)->assertOk();
        $this->visit("/physics/announcement/view/$foreign->id", $manager)->assertNotFound();
    }

    public function test_without_announcements_there_are_no_pages(): void
    {
        $announcement = $this->announcement('Here');
        $this->journal->update(['enable_announcements' => false]);

        $this->visit('/physics/announcement')->assertNotFound();
        $this->visit("/physics/announcement/view/$announcement->id")->assertNotFound();
        $this->visit('/index/announcement')->assertNotFound();
    }

    public function test_the_site_has_its_own(): void
    {
        Site::current()->update(['enable_announcements' => true]);
        $ours = Announcement::factory()->create(['assoc_id' => null, 'title' => ['en' => 'New journal']]);
        $theirs = $this->announcement('Of physics');

        $this->visit('/index/announcement')->assertOk()->assertSee("/announcement/view/$ours->id")->assertSee('New journal')->assertDontSee('Of physics');
        $this->visit("/index/announcement/view/$ours->id")->assertOk();
        $this->visit("/index/announcement/view/$theirs->id")->assertNotFound();
        $this->visit("/physics/announcement/view/$ours->id")->assertNotFound();
    }

    public function test_the_number_of_queries_does_not_grow(): void
    {
        $this->announcement('One', ['type_id' => AnnouncementType::factory()->for($this->journal)]);
        $this->queriesFor('/physics/announcement');
        $before = $this->queriesFor('/physics/announcement');
        foreach (range(1, 4) as $number) {
            $this->announcement("More $number", ['type_id' => AnnouncementType::factory()->for($this->journal)]);
        }

        $this->assertSame($before, $this->queriesFor('/physics/announcement'));
        $this->assertLessThan(25, $before);
    }

    /** @param array<string, mixed> $attributes */
    private function announcement(string $title, array $attributes = []): Announcement
    {
        return Announcement::factory()->create(['assoc_id' => $this->journal->id, 'title' => ['en' => $title], ...$attributes]);
    }
}
