<?php

namespace Tests\Feature\Site;

use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\LibraryFile;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;

final class AboutPagesTest extends PageTestCase
{
    public function test_the_journal_tells_about_itself(): void
    {
        $this->journal->update(['about' => ['en' => '<p>We print <b>physics</b>.</p>'], 'description' => ['en' => '<p>In short</p>']]);

        $this->visit('/physics/about')->assertOk()
            ->assertSee('<p>We print <b>physics</b>.</p>', false)
            ->assertSee('<meta name="description" content="In short">', false);
    }

    public function test_how_to_submit(): void
    {
        $this->visit('/physics/about/submissions')->assertOk()->assertSee(__('author.submit.notAccepting'));

        $this->journal->update([
            'author_guidelines' => ['en' => '<p>Write well</p>'], 'submission_checklist' => ['en' => '<ul><li>Read twice</li></ul>'],
            'copyright_notice' => ['en' => '<p>Yours</p>'], 'privacy_statement' => ['en' => '<p>We keep nothing</p>'],
        ]);
        $open = $this->section('Articles & more');
        $this->section('Editorials', ['editor_restricted' => true]);
        $closed = $this->section('Old section', ['is_inactive' => true]);

        $this->visit('/physics/about/submissions')->assertOk()
            ->assertSeeInOrder(['http://localhost/physics/en/login?source=%2Fphysics%2Fen%2Fsubmission', 'http://localhost/physics/en/user/register', 'Write well', 'Read twice', 'Articles &amp; more', 'Yours', 'We keep nothing'], false)
            ->assertDontSee('Editorials')->assertDontSee('Old section')
            ->assertDontSee('sectionId');
        $this->visit('/physics/about/submissions', $this->userWithRole(Role::Author, $this->journal))->assertOk()
            ->assertSee("http://localhost/physics/en/submission?sectionId&#61;$open->id", false)
            ->assertSee('href="http://localhost/physics/en/submissions"', false)
            ->assertDontSee('Editorials')->assertDontSee('user/register');
        // A reader has no list of submissions.
        $this->visit('/physics/about/submissions', $this->userWithRole(Role::Reader, $this->journal))->assertOk()
            ->assertSee('Make a new submission</a>.', false)->assertDontSee('href="http://localhost/physics/en/submissions"', false);
        config(['pkp.sitewide_privacy_statement' => true]);
        Site::current()->update(['privacy_statement' => ['en' => 'One for all journals']]);
        $this->visit('/physics/about/submissions')->assertSee('One for all journals')->assertDontSee('We keep nothing');
        // Editors see all, but cannot submit to one that is closed.
        $this->visit('/physics/about/submissions', $this->userWithRole(Role::SectionEditor, $this->journal))->assertOk()->assertSee('Editorials')
            ->assertSee('Old section')->assertDontSee("sectionId&#61;$closed->id", false);
        $this->visit('/physics/about/submissions', $this->userWithRole(Role::SiteAdmin, null))->assertOk()->assertSee('Editorials');

        $open->update(['editor_restricted' => true]);
        $this->visit('/physics/about/submissions', $this->userWithRole(Role::Reader, $this->journal))->assertSee(__('author.submit.notAccepting'));
        $this->visit('/physics/about/submissions', $this->userWithRole(Role::Manager, $this->journal))->assertDontSee(__('author.submit.notAccepting'));
        $open->update(['editor_restricted' => false]);

        $this->journal->update(['disable_user_reg' => true]);
        $this->visit('/physics/about/submissions')->assertOk()->assertDontSee('user/register')->assertSee('to make a submission');

        $this->journal->update(['disable_submissions' => true]);
        $this->visit('/physics/about/submissions')->assertOk()->assertSee(__('author.submit.notAccepting'))->assertDontSee('Write well');
    }

    public function test_the_masthead_has_who_is_there_now(): void
    {
        $editors = $this->group('Editors');
        $this->member($editors, 'Ada', '2020-03-01', attributes: ['orcid' => 'https://orcid.org/0000-0002-1825-0097', 'is_orcid_verified' => true, 'affiliation' => ['en' => 'University of X']]);
        $this->member($editors, 'Former', '2010-03-01', '2015-02-01');
        $this->member($editors, 'Shy', '2020-03-01', masthead: false);
        $this->member($this->group('Assistants', ['masthead' => false]), 'Helper', '2020-03-01');

        $this->visit('/physics/about/editorialMasthead')->assertOk()
            ->assertSeeInOrder(['Editors', 'Ada', 'https://orcid.org/0000-0002-1825-0097', '(2020 – current)', 'University of X'])
            ->assertSee('http://localhost/physics/en/about/editorialHistory')
            ->assertDontSee('Former')->assertDontSee('Shy')->assertDontSee('Helper')
            ->assertDontSee('Previous Year');
        $this->visit('/physics/about/editorialTeam')->assertRedirect('http://localhost/physics/en/about/editorialMasthead');
    }

    public function test_the_masthead_thanks_the_reviewers_of_last_year(): void
    {
        $reviewer = $this->member($this->group('Reviewers', ['role_id' => Role::Reviewer]), 'Reviewing Rita', '2020-03-01');
        ReviewAssignment::factory()->create([
            'submission_id' => Submission::factory()->for($this->journal)->create()->id, 'reviewer_id' => $reviewer->id, 'stage_id' => WorkflowStage::Review, 'date_completed' => now()->subYear(),
        ]);

        $this->visit('/physics/about/editorialMasthead')->assertOk()->assertDontSee('Rita');
        $this->journal->update(['enable_enrollment_masthead_reviewers' => true]);
        $this->visit('/physics/about/editorialMasthead')->assertOk()->assertSee('Reviewing Rita')->assertSee('reviewers for '.(now()->year - 1));

        ReviewAssignment::query()->update(['cancelled' => true]);
        $this->visit('/physics/about/editorialMasthead')->assertOk()->assertDontSee('Rita');
    }

    public function test_the_history_has_every_period(): void
    {
        $this->journal->update(['editorial_history' => ['en' => '<p>Founded in 1950</p>']]);
        $editors = $this->group('Editors');
        $former = $this->member($editors, 'Former', '2010-03-01', '2015-02-01');
        $former->memberships()->create(['user_group_id' => $editors->id, 'date_start' => '2017-01-01', 'date_end' => '2018-01-01', 'masthead' => true]);
        $this->member($editors, 'Present', '2020-03-01');

        $this->visit('/physics/about/editorialHistory')->assertOk()
            ->assertSeeInOrder(['Editors', 'Former', '(2017 – 2018, 2010 – 2015)', 'Founded in 1950'])
            ->assertDontSee('Present');
    }

    public function test_a_journal_can_have_a_text_instead_of_the_lists(): void
    {
        $this->journal->update(['enable_enrollment_masthead' => false, 'editorial_history' => ['en' => '<p>Ada and Bob</p>']]);
        $this->member($this->group('Editors'), 'Carol', '2020-03-01');

        $this->visit('/physics/about/editorialMasthead')->assertOk()->assertSee('<p>Ada and Bob</p>', false)->assertDontSee('Carol')->assertDontSee('editorialHistory');
        $this->visit('/physics/about/editorialHistory')->assertRedirect('http://localhost/physics/en/about/editorialMasthead');
    }

    public function test_the_contact_page(): void
    {
        $this->journal->update([
            'mailing_address' => "1 Main St\n<b>Town</b>", 'contact_name' => 'Ada', 'contact_email' => 'ada@example.org', 'contact_phone' => '+1 555', 'contact_affiliation' => ['en' => 'University'],
            'support_name' => 'Bob', 'support_email' => null, 'support_phone' => null,
        ]);

        $this->visit('/physics/about/contact')->assertOk()
            ->assertSee("1 Main St\n&lt;b&gt;Town&lt;/b&gt;", false)
            ->assertSeeInOrder([__('about.contact.principalContact'), 'Ada', 'University', 'Phone:', '+1 555', 'mailto:ada@example.org', __('about.contact.supportContact'), 'Bob']);
    }

    public function test_the_privacy_statement_is_that_of_the_journal_or_of_the_site(): void
    {
        $this->visit('/physics/about/privacy')->assertNotFound();
        $this->visit('/index/about/privacy')->assertNotFound();

        $this->journal->update(['privacy_statement' => ['en' => '<p>Ours</p>']]);
        Site::current()->update(['privacy_statement' => ['en' => '<p>Of all</p>']]);
        $this->visit('/physics/about/privacy')->assertOk()->assertSee('<p>Ours</p>', false);
        $this->visit('/index/about/privacy')->assertOk()->assertSee('<p>Of all</p>', false);

        config(['pkp.sitewide_privacy_statement' => true]);
        $this->visit('/physics/about/privacy')->assertOk()->assertSee('<p>Of all</p>', false);
    }

    public function test_about_the_software(): void
    {
        $this->visit('/physics/about/aboutThisPublishingSystem')->assertOk()->assertSee('Open Journal Systems '.config('pkp.version').',')->assertSee('href="http://localhost/physics/en/about/contact"', false);
        $this->visit('/index/about/aboutThisPublishingSystem')->assertOk()->assertSee('This site uses');
    }

    /** @return list<array{string, string}> */
    public static function informationPages(): array
    {
        return [['readers', 'reader_information'], ['authors', 'author_information'], ['librarians', 'librarian_information'], ['competingInterestGuidelines', 'competing_interests']];
    }

    #[DataProvider('informationPages')]
    public function test_information_pages(string $page, string $setting): void
    {
        $this->visit("/physics/information/$page")->assertNotFound();
        $this->journal->update([$setting => ['en' => '<p>Good to know</p>']]);
        $this->visit("/physics/information/$page")->assertOk()->assertSee('<p>Good to know</p>', false);
    }

    public function test_other_information_pages(): void
    {
        $this->visit('/physics/information/sampleCopyrightWording')->assertOk()->assertSee('<h3>Proposed Creative Commons Copyright Notices</h3>', false);
        $this->visit('/physics/information/nothing')->assertNotFound();
        $this->visit('/physics/information')->assertRedirect('http://localhost/physics/en');
        $this->visit('/physics/information/index')->assertRedirect('http://localhost/physics/en');
    }

    /** @return iterable<string, array{string, string}> */
    public static function editLinks(): iterable
    {
        yield 'about' => ['about', 'context#masthead'];
        yield 'contact' => ['about/contact', 'context#contact'];
        yield 'history' => ['about/editorialHistory', 'context#masthead'];
        yield 'submissions' => ['about/submissions', 'workflow#submission/instructions'];
        yield 'privacy on the page about submissions' => ['about/submissions', 'website#setup/privacy'];
        yield 'information' => ['information/readers', 'website#setup/information'];
        yield 'announcements' => ['announcement', 'announcements'];
    }

    #[DataProvider('editLinks')]
    public function test_who_may_change_a_text_is_led_to_its_settings(string $page, string $tab): void
    {
        $this->journal->update([
            'author_guidelines' => ['en' => '<p>Write well</p>'], 'privacy_statement' => ['en' => '<p>We keep nothing</p>'],
            'reader_information' => ['en' => '<p>Read</p>'], 'enable_announcements' => true,
        ]);
        $this->section('Articles');
        $link = "href=\"http://localhost/physics/en/management/settings/$tab\"";

        $this->visit("/physics/$page", $this->userWithRole(Role::Manager, $this->journal, ['permit_settings' => true]))->assertOk()->assertSee($link, false);
        $this->visit("/physics/$page", $this->userWithRole(Role::SectionEditor, $this->journal))->assertOk()->assertDontSee($link, false);
        $this->visit("/physics/$page")->assertOk()->assertDontSee($link, false);

        $isForAnnouncements = $tab === 'announcements';
        $this->visit("/physics/$page", $this->userWithRole(Role::Manager, $this->journal, ['permit_settings' => false]))->assertOk()
            ->{$isForAnnouncements ? 'assertSee' : 'assertDontSee'}($link, false);
    }

    public function test_a_file_of_the_library_that_is_for_everybody(): void
    {
        Storage::fake('local');
        $file = LibraryFile::factory()->for($this->journal)->create(['public_access' => true, 'original_file_name' => 'form.pdf']);
        Storage::disk('local')->put($file->path(), '%PDF');
        $private = LibraryFile::factory()->for($this->journal)->create(['public_access' => false]);
        $foreign = LibraryFile::factory()->create(['public_access' => true]);

        $this->visit("/physics/libraryFiles/downloadPublic/$file->id")->assertOk()->assertHeader('Content-Disposition', 'inline; filename='.$file->downloadName());
        $this->visit("/physics/libraryFiles/downloadPublic/$private->id")->assertNotFound();
        $this->visit("/physics/libraryFiles/downloadPublic/$foreign->id")->assertNotFound();

        $this->journal->update(['restrict_site_access' => true]);
        $this->visit("/physics/libraryFiles/downloadPublic/$file->id")->assertRedirect('http://localhost/physics/en/login');
    }

    public function test_more_people_need_no_more_queries(): void
    {
        $this->journal->update(['enable_enrollment_masthead_reviewers' => true]);
        $editors = $this->group('Editors');
        $this->member($editors, 'One', '2020-01-01');
        $this->queriesFor('/physics/about/editorialMasthead');
        $before = $this->queriesFor('/physics/about/editorialMasthead');
        foreach (['Two', 'Three', 'Four'] as $name) {
            $this->member($editors, $name, '2020-01-01');
            $this->member($this->group("Group of $name"), "$name more", '2020-01-01');
        }

        $this->assertSame($before, $this->queriesFor('/physics/about/editorialMasthead'));
        $this->assertLessThan(25, $before);
    }

    /** @param array<string, mixed> $attributes */
    private function section(string $title, array $attributes = []): Section
    {
        return Section::factory()->for($this->journal)->create(['title' => ['en' => $title], 'policy' => ['en' => '<p>Policy</p>'], ...$attributes]);
    }

    /** @param array<string, mixed> $attributes */
    private function group(string $name, array $attributes = []): UserGroup
    {
        return UserGroup::factory()->create(['context_id' => $this->journal->id, 'role_id' => Role::SectionEditor, 'name' => ['en' => $name], 'masthead' => true, ...$attributes]);
    }

    /** @param array<string, mixed> $attributes */
    private function member(UserGroup $group, string $name, string $from, ?string $until = null, bool $masthead = true, array $attributes = []): User
    {
        $user = User::factory()->create(['given_name' => ['en' => $name], 'family_name' => [], 'preferred_public_name' => [], ...$attributes]);
        $user->memberships()->create(['user_group_id' => $group->id, 'date_start' => $from, 'date_end' => $until, 'masthead' => $masthead]);

        return $user;
    }
}
