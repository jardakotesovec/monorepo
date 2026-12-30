<?php

namespace Tests\Feature\Models;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Enums\InvitationStatus;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Enums\NavigationMenuItemType;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\AnnouncementType;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\DefaultEmailTemplate;
use Pkp\Core\Models\EmailTemplate;
use Pkp\Core\Models\Highlight;
use Pkp\Core\Models\InstalledVersion;
use Pkp\Core\Models\Institution;
use Pkp\Core\Models\InstitutionIpRange;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Models\NavigationMenu;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserComment;
use Pkp\Core\Models\UserCommentReport;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class AdminModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_announcements_keep_their_fields_and_belong_to_a_journal_or_the_site(): void
    {
        $journal = Journal::factory()->create();
        $type = AnnouncementType::factory()->create(['context_id' => $journal->id, 'name' => ['en' => 'Call for papers']]);
        $announcement = $journal->announcements()->create([
            'type_id' => $type->id,
            'title' => ['en' => 'News', 'fr_CA' => 'Nouvelles'],
            'description_short' => ['en' => '<p>Short<script>alert(1)</script></p>'],
            'image' => ['name' => 'a.png', 'uploadName' => '1.png', 'altText' => 'A'],
        ]);
        $ofSite = Announcement::create(['title' => ['en' => 'Site news']]);

        $found = Announcement::with('context', 'type')->orderBy('announcement_id')->get();

        $this->assertTrue($found[0]->context->is($journal));
        $this->assertSame('Nouvelles', $found[0]->title->in('fr_CA'));
        $this->assertSame('<p>Short</p>', $found[0]->description_short->in('en'));
        $this->assertSame('1.png', $found[0]->image['uploadName']);
        $this->assertSame('Call for papers', $found[0]->type->name->in('en'));
        $this->assertTrue($found[0]->date_posted->isToday());
        $this->assertNull($found[1]->context);
        $this->assertSame([$announcement->id], $journal->announcements()->pluck('announcement_id')->all());
        $this->assertSame([$ofSite->id], Announcement::where('assoc_id', null)->pluck('announcement_id')->all());
        $this->assertSame([$announcement->id], $type->announcements->modelKeys());
    }

    public function test_announcements_are_active_through_the_day_they_expire(): void
    {
        $journal = Journal::factory()->create();
        $create = fn (?string $expires) => Announcement::factory()->create(['assoc_id' => $journal->id, 'date_expire' => $expires]);
        $announcements = collect([$create(null), $create('tomorrow'), $create('today'), $create('yesterday')]);

        $this->assertSame([true, true, true, false], $announcements->map->isActive()->all());
        $this->assertEqualsCanonicalizing(
            $announcements->take(3)->pluck('announcement_id')->all(),
            Announcement::query()->active()->pluck('announcement_id')->all(),
        );
    }

    public function test_highlights_come_in_their_order(): void
    {
        $journal = Journal::factory()->create();
        $second = Highlight::factory()->create(['context_id' => $journal->id, 'sequence' => 2]);
        $first = Highlight::factory()->create(['context_id' => $journal->id, 'sequence' => 1, 'url_text' => ['en' => 'More']]);

        $this->assertSame([$first->id, $second->id], $journal->highlights->modelKeys());
        $this->assertSame('More', $journal->highlights[0]->url_text->in('en'));
    }

    public function test_a_menu_gives_its_entries_by_level(): void
    {
        $journal = Journal::factory()->create();
        $menu = NavigationMenu::factory()->create(['context_id' => $journal->id]);
        [$home, $about, $contact] = NavigationMenuItem::factory(3)->create(['context_id' => $journal->id])->all();
        $menu->assignments()->create(['navigation_menu_item_id' => $about->id, 'seq' => 1]);
        $menu->assignments()->create(['navigation_menu_item_id' => $home->id, 'seq' => 0]);
        $menu->assignments()->create(['navigation_menu_item_id' => $contact->id, 'seq' => 0, 'parent_id' => $about->id]);

        $menu = NavigationMenu::with('assignments.item', 'assignments.parentItem', 'items')->findOrFail($menu->id);
        $top = $menu->entries();

        $this->assertSame([$home->id, $about->id], $top->pluck('navigation_menu_item_id')->all());
        $this->assertSame([], $menu->entries($top[0])->all());
        $this->assertTrue($menu->entries($top[1])->sole()->item->is($contact));
        $this->assertTrue($menu->entries($top[1])->sole()->parentItem->is($about));
        $this->assertCount(3, $menu->items);
        $this->assertCount(3, $journal->navigationMenuItems);
    }

    public function test_a_menu_item_has_its_own_or_the_standard_title(): void
    {
        $item = NavigationMenuItem::factory()->create([
            'type' => NavigationMenuItemType::Search->value,
            'title' => [],
            'title_locale_key' => 'common.search',
        ]);

        $this->assertSame(NavigationMenuItemType::Search, $item->fresh()->builtInType());
        $this->assertSame('Search', $item->displayTitle(locale: 'en'));
        $this->assertSame('Find', $item->fill(['title' => ['en' => 'Find']])->displayTitle(locale: 'en'));
        $this->assertNull($item->fill(['type' => 'NMI_TYPE_OF_A_PLUGIN'])->builtInType());
    }

    public function test_the_email_template_in_use_combines_the_journals_text_with_the_defaults(): void
    {
        $journal = Journal::factory()->create();
        foreach (['en' => 'Hello', 'fr_CA' => 'Bonjour'] as $locale => $subject) {
            DefaultEmailTemplate::factory()->create(['email_key' => 'GREETING', 'locale' => $locale, 'subject' => $subject, 'body' => "<p>$subject</p>"]);
        }

        $default = EmailTemplate::inUse('GREETING', $journal);
        $this->assertFalse($default->exists);
        $this->assertSame('Bonjour', $default->text('subject')->in('fr_CA'));

        EmailTemplate::factory()->create([
            'context_id' => $journal->id,
            'email_key' => 'GREETING',
            'subject' => ['en' => 'Dear author', 'fr_CA' => ''],
            'body' => ['en' => '<a href="{$submissionUrl}">Open</a>'],
        ]);

        $own = EmailTemplate::inUse('GREETING', $journal);
        // What the journal emptied stays empty.
        $this->assertSame(['en' => 'Dear author', 'fr_CA' => ''], collect($own->text('subject')->all())->sortKeys()->all());
        $this->assertSame('<a href="{$submissionUrl}">Open</a>', $own->text('body')->in('en'));
        $this->assertFalse($own->isDirty());
        $this->assertFalse($own->isAdditional());

        $this->assertSame('Hello', EmailTemplate::inUse('GREETING', Journal::factory()->create())->text('subject')->in('en'));
        $this->assertSame('Hello', EmailTemplate::inUse('GREETING', null)->text('subject')->in('en'));
        $this->assertNull(EmailTemplate::inUse('UNKNOWN', $journal));
    }

    public function test_an_email_is_sent_in_a_language_that_has_subject_and_body(): void
    {
        $template = EmailTemplate::factory()->create([
            'subject' => ['en' => 'Hello', 'fr_CA' => 'Bonjour'],
            'body' => ['en' => '<p>Hello</p>'],
        ])->load('defaults');

        $this->assertSame('en', $template->bestLocale('fr_CA'));
        $this->assertSame('en', $template->bestLocale('en'));
    }

    public function test_invitations_have_types_and_hide_their_secrets(): void
    {
        $invitation = Invitation::factory()->create(['payload' => ['username' => 'ana']])->fresh();

        $this->assertSame(InvitationType::UserRoles, $invitation->type);
        $this->assertSame(InvitationStatus::Pending, $invitation->status);
        $this->assertSame(['username' => 'ana'], $invitation->payload);
        $this->assertTrue($invitation->hasKey('invitation-key'));
        $this->assertFalse($invitation->hasKey('another-key'));
        $this->assertArrayNotHasKey('payload', $invitation->toArray());
        $this->assertArrayNotHasKey('key_hash', $invitation->toArray());
        $this->assertNotNull($invitation->created_at);
        $this->assertNotNull($invitation->inviter);
        $this->assertNull($invitation->user);
    }

    public function test_only_pending_invitations_that_have_not_expired_are_open(): void
    {
        $journal = Journal::factory()->create();
        $open = Invitation::factory()->create(['context_id' => $journal->id]);
        $closed = [
            Invitation::factory()->create(['context_id' => $journal->id, 'expiry_date' => now()->subMinute()]),
            Invitation::factory()->create(['context_id' => $journal->id, 'status' => InvitationStatus::Accepted]),
            Invitation::factory()->create(['context_id' => $journal->id, 'status' => InvitationStatus::Draft, 'expiry_date' => null]),
        ];

        $this->assertSame([$open->id], $journal->invitations()->open()->pluck('invitation_id')->all());
        $this->assertTrue($open->isOpen());
        foreach ($closed as $invitation) {
            $this->assertFalse($invitation->isOpen());
        }
    }

    #[DataProvider('ipRanges')]
    public function test_ip_ranges_are_read_from_text(string $text, string $start, ?string $end): void
    {
        $range = InstitutionIpRange::fromText($text);

        $this->assertSame(ip2long($start), $range->ip_start);
        $this->assertSame($end === null ? null : ip2long($end), $range->ip_end);
    }

    public static function ipRanges(): array
    {
        return [
            'single' => [' 10.0.0.1 ', '10.0.0.1', null],
            'wildcard' => ['10.1.*.*', '10.1.0.0', '10.1.255.255'],
            'range' => ['10.0.0.1 - 10.0.0.9', '10.0.0.1', '10.0.0.9'],
            'range with wildcards' => ['10.0.1.* - 10.0.3.*', '10.0.1.0', '10.0.3.255'],
            'cidr' => ['10.0.5.7/16', '10.0.0.0', '10.0.255.255'],
            'cidr of one address' => ['10.0.0.1/32', '10.0.0.1', null],
            'all' => ['200.0.0.1/0', '0.0.0.0', '255.255.255.255'],
        ];
    }

    #[DataProvider('invalidIpRanges')]
    public function test_other_text_is_not_an_ip_range(string $text): void
    {
        $this->expectException(InvalidArgumentException::class);
        InstitutionIpRange::fromText($text);
    }

    public static function invalidIpRanges(): array
    {
        return [[''], ['10.0.0'], ['10.0.0.300'], ['010.0.0.1'], ['10.0.0.0/33'], ['10.0.0.9 - 10.0.0.1'], ['2001:db8::1']];
    }

    public function test_institutions_are_found_by_ip_address(): void
    {
        $journal = Journal::factory()->create();
        $institution = Institution::factory()->create(['context_id' => $journal->id]);
        $institution->ipRanges()->saveMany([InstitutionIpRange::fromText('10.0.0.0/24'), InstitutionIpRange::fromText('192.168.1.1')]);
        $elsewhere = Institution::factory()->create();
        $elsewhere->ipRanges()->save(InstitutionIpRange::fromText('10.0.0.0/8'));

        foreach (['10.0.0.200' => 1, '192.168.1.1' => 1, '192.168.1.2' => 0, '10.0.1.0' => 0, '::1' => 0] as $ip => $count) {
            $this->assertSame($count, $journal->institutions()->withIp($ip)->count(), $ip);
        }

        $institution->delete();
        $this->assertSame(0, $journal->institutions()->withIp('10.0.0.200')->count());
        $this->assertNotNull(Institution::withTrashed()->findOrFail($institution->id)->deleted_at);
    }

    public function test_readers_see_approved_comments_and_their_own(): void
    {
        $publication = Publication::factory()->create();
        [$author, $other] = User::factory(2)->create()->all();
        $waiting = UserComment::factory()->create(['publication_id' => $publication->id, 'user_id' => $author->id]);
        $approved = UserComment::factory()->approved()->create(['publication_id' => $publication->id]);
        $seenBy = fn (?User $user) => $publication->userComments()->visibleTo($user)->orderBy('user_comment_id')->pluck('user_comment_id')->all();

        $this->assertSame([$waiting->id, $approved->id], $seenBy($author));
        $this->assertSame([$approved->id], $seenBy($other));
        $this->assertSame([$approved->id], $seenBy(null));
    }

    public function test_comments_are_cleaned_and_can_be_reported(): void
    {
        $comment = UserComment::factory()->approved()->create(['comment_text' => '<p>Good</p><script>alert(1)</script>', 'approved_by_user_id' => 5]);
        $report = UserCommentReport::factory()->create(['user_comment_id' => $comment->id]);

        $found = UserComment::with('reports.user', 'user', 'publication', 'context')->findOrFail($comment->id);

        $this->assertSame('<p>Good</p>', $found->comment_text);
        $this->assertTrue($found->is_approved);
        $this->assertTrue($found->approved_at->isToday());
        $this->assertSame(5, $found->approved_by_user_id);
        $this->assertTrue($found->context->is($found->publication->submission()->first()->context()->first()));
        $this->assertTrue($found->reports->sole()->is($report));
        $this->assertTrue($report->comment->is($comment));
    }

    public function test_the_current_version_is_that_of_the_application(): void
    {
        InstalledVersion::query()->delete();
        InstalledVersion::factory()->create(['minor' => 5, 'current' => false]);
        InstalledVersion::factory()->create(['build' => 1]);
        InstalledVersion::factory()->create(['product_type' => 'plugins.generic', 'product' => 'webFeed']);

        $this->assertSame('3.6.0.1', InstalledVersion::current()->number());
        $this->assertTrue(InstalledVersion::current()->current);
    }
}
