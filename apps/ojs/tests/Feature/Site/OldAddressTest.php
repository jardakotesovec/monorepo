<?php

namespace Tests\Feature\Site;

use App\Models\IssueFile;
use App\Models\IssueGalley;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\LibraryFile;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\StoredFile;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Galleys\Galley;

/**
 * All public addresses of versions 2 and 3, as other sites, emails and search
 * engines have them. They have no language here, which all of them can.
 */
final class OldAddressTest extends PageTestCase
{
    /** @var array<string, string> */
    private array $names;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->journal->update([
            'enable_announcements' => true, 'enable_enrollment_masthead' => true, 'enable_lockss' => true, 'enable_clockss' => true, 'enable_oai' => true,
            'privacy_statement' => ['en' => 'We keep nothing'],
            ...array_fill_keys(['reader_information', 'author_information', 'librarian_information', 'competing_interests'], ['en' => 'Text']),
        ]);

        $issue = $this->issue();
        $this->journal->update(['current_issue_id' => $issue->id]);
        $article = $this->article(['issue_id' => $issue->id, 'title' => ['en' => 'Article'], 'url_path' => 'salt']);
        Contributor::factory()->for($article)->create(['given_name' => ['en' => 'Lise'], 'family_name' => ['en' => 'Meitner']]);
        $issueFile = IssueFile::factory()->for($issue)->create(['file_type' => 'application/pdf']);
        Storage::disk('local')->put($issueFile->setRelation('issue', $issue)->path(), '%PDF');

        $this->names = [
            '{sub}' => (string) $article->submission_id,
            '{version}' => (string) $article->id,
            '{gal}' => (string) $this->galley($article)->id,
            '{iss}' => (string) $issue->id,
            '{issgal}' => (string) IssueGalley::factory()->for($issue)->create(['file_id' => $issueFile->file_id])->galley_id,
            '{announcement}' => (string) Announcement::factory()->for($this->journal)->create(['date_posted' => now()->subDay(), 'date_expire' => null])->id,
            '{item}' => (string) NavigationMenuItem::factory()->for($this->journal)->create(['type' => 'NMI_TYPE_CUSTOM', 'path' => 'history/early'])->id,
        ];
        Category::factory()->for($this->journal)->create(['path' => 'stars']);
    }

    public function test_files_with_a_name_in_their_address_are_found_too(): void
    {
        foreach ([
            'article/viewArticle/{sub}/pdf' => 'article/view/{sub}/pdf',
            'issue/viewIssue/{iss}/whole' => 'issue/view/{iss}/whole',
            'api/v1/submissions/{sub}/publications/{version}/jats/download' => 'article/jats/{sub}/{version}',
        ] as $old => $new) {
            $this->visit('/physics/en/'.strtr($old, $this->names))->assertStatus(301)->assertRedirect(url('physics/en/'.strtr($new, $this->names)));
        }
    }

    public function test_every_public_address_leads_to_its_page(): void
    {
        foreach ([
            '' => '',
            'index' => '',

            'article/view/{sub}' => 'article/view/salt',
            'article/view/salt' => 'article/view/salt',
            'article/view/{sub}/{gal}' => 'article/view/salt/{gal}',
            'article/view/salt/{gal}/999999' => 'article/download/salt/{gal}/999999' /* no such file */,
            'article/view/{sub}/version/{version}' => 'article/view/{sub}/version/{version}',
            'article/view/{sub}/version/{version}/{gal}' => 'article/view/{sub}/version/{version}/{gal}',
            'article/download/{sub}/{gal}' => 'article/download/{sub}/{gal}',
            'article/download/{sub}/{gal}?inline=1' => 'article/download/{sub}/{gal}?inline=1',
            'article/download/{sub}/version/{version}/{gal}' => 'article/download/{sub}/version/{version}/{gal}',
            'article/viewArticle/{sub}' => 'article/view/salt',
            'article/viewArticle/{sub}/{gal}' => 'article/view/salt/{gal}',
            'article/viewPDFInterstitial/{sub}/{gal}' => 'article/view/salt/{gal}',
            'article/viewDownloadInterstitial/{sub}/{gal}' => 'article/view/salt/{gal}',
            'rt/printerFriendly/{sub}/0' => 'article/view/salt',
            'rt/metadata/{sub}/{gal}' => 'article/view/salt',
            'rt/captureCite/{sub}/0/ApaCitationPlugin' => 'article/view/salt',
            'comment/view/{sub}/0' => 'article/view/salt',

            'issue' => 'issue/view/{iss}',
            'issue/index' => 'issue/view/{iss}',
            'issue/current' => 'issue/view/{iss}',
            'issue/view/{iss}' => 'issue/view/{iss}',
            'issue/view/{iss}/showToc' => 'issue/view/{iss}',
            'issue/view/{iss}/{issgal}' => 'issue/view/{iss}/{issgal}',
            'issue/viewIssue/{iss}' => 'issue/view/{iss}',
            'issue/viewIssue/{iss}/{issgal}' => 'issue/view/{iss}/{issgal}',
            'issue/viewIssue/{iss}/showToc' => 'issue/view/{iss}',
            'issue/viewFile/{iss}/{issgal}' => 'issue/view/{iss}/{issgal}',
            'issue/viewDownloadInterstitial/{iss}/{issgal}' => 'issue/view/{iss}/{issgal}',
            'issue/download/{iss}/{issgal}' => 'issue/download/{iss}/{issgal}',
            'issue/archive' => 'issue/archive',
            'issue/archive/1' => 'issue/archive/1',

            'catalog/category/stars' => 'catalog/category/stars',
            'catalog/category/stars?categoryPage=1' => 'catalog/category/stars?categoryPage=1',

            'search' => 'search',
            'search/index?query=salt' => 'search?query=salt',
            'search/search?query=salt' => 'search?query=salt',
            'search/similarDocuments?articleId={sub}' => 'search?articleId={sub}',
            'search/advanced' => 'search',
            'search/results?query=salt' => 'search?query=salt',
            'search/advancedResults?query=salt' => 'search?query=salt',
            'search/authors' => 'search',
            'search/authors/view?firstName=Lise&middleName=&lastName=Meitner&affiliation=X&country=AT' => 'search?author=Lise%20Meitner',
            'search/titles' => 'issue/archive',
            'search/categories' => 'search',
            'search/categories/view' => 'search',

            'about' => 'about',
            'about/index' => 'about',
            'about/submissions' => 'about/submissions',
            'about/contact' => 'about/contact',
            'about/editorialMasthead' => 'about/editorialMasthead',
            'about/editorialHistory' => 'about/editorialHistory',
            'about/editorialTeam' => 'about/editorialMasthead',
            'about/editorialTeamBio/5' => 'about/editorialMasthead',
            'about/editorialPolicies' => 'about',
            'about/journalSponsorship' => 'about',
            'about/history' => 'about',
            'about/siteMap' => 'about',
            'about/privacy' => 'about/privacy',
            'about/aboutThisPublishingSystem' => 'about/aboutThisPublishingSystem',

            'announcement' => 'announcement',
            'announcement/index' => 'announcement/index',
            'announcement/view/{announcement}' => 'announcement/view/{announcement}',

            'information' => '',
            'information/readers' => 'information/readers',
            'information/authors' => 'information/authors',
            'information/librarians' => 'information/librarians',
            'information/competingInterestGuidelines' => 'information/competingInterestGuidelines',
            'information/sampleCopyrightWording' => 'information/sampleCopyrightWording',

            'navigationMenu/view/{item}' => 'history/early',
            'history/early' => 'history/early',

            'gateway' => '',
            'gateway/index' => '',
            'gateway/lockss' => 'gateway/lockss',
            'gateway/lockss?year=2025' => 'gateway/lockss?year=2025',
            'gateway/clockss' => 'gateway/clockss',
            'gateway/plugin/WebFeedGatewayPlugin/atom' => 'gateway/plugin/WebFeedGatewayPlugin/atom',
            'gateway/plugin/WebFeedGatewayPlugin/rss' => 'gateway/plugin/WebFeedGatewayPlugin/rss',
            'gateway/plugin/WebFeedGatewayPlugin/rss2' => 'gateway/plugin/WebFeedGatewayPlugin/rss2',
            'gateway/plugin/AnnouncementFeedGatewayPlugin/atom' => 'gateway/plugin/AnnouncementFeedGatewayPlugin/atom',
            'gateway/plugin/AnnouncementFeedGatewayPlugin/rss' => 'gateway/plugin/AnnouncementFeedGatewayPlugin/rss',
            'gateway/plugin/AnnouncementFeedGatewayPlugin/rss2' => 'gateway/plugin/AnnouncementFeedGatewayPlugin/rss2',

            'login' => 'login',
            'login/index' => 'login',
            'login/signIn' => 'login',
            'login/signOutAsUser' => 'login',
            'login/lostPassword' => 'login/lostPassword',
            'login/requestResetPassword' => 'login/lostPassword',
            'login/resetPassword/lise?confirm=0123456789' => 'login/resetPassword/lise?confirm=0123456789',
            'user/register' => 'user/register',
            'user/registerUser' => 'user/register',
            'user/activateUser/lise/0123456789' => 'login',
        ] as $old => $new) {
            $this->assertLeadsTo($new, $old);
        }
    }

    public function test_what_machines_ask_for_has_no_other_address(): void
    {
        foreach (['oai?verb=Identify', 'sitemap'] as $path) {
            $this->visit("/physics/$path")->assertOk();
            $this->visit("/physics/en/$path")->assertOk();
        }

        foreach (['index', '_'] as $site) {
            $this->visit("/$site/oai?verb=Identify")->assertOk();
            $this->visit("/$site/sitemap")->assertOk();
        }
    }

    public function test_pages_for_people_with_an_account_ask_them_to_sign_in(): void
    {
        $user = User::factory()->create();

        foreach ([
            'user' => 'user/profile',
            'user/index' => 'user/profile',
            'user/profile' => 'user/profile',
            'user/profile/roles' => 'user/profile#roles',
            'user/subscriptions' => null,
            'user/purchaseSubscription/individual/5' => null,
            'user/payPurchaseSubscription/individual/5' => null,
            'user/payRenewSubscription/individual/5' => null,
            'user/payMembership' => null,
            'reviewResponse/requestAuthorResponse?reviewRoundId=5' => 'submissions?reviewRoundId=5',
        ] as $old => $new) {
            $this->assertStringContainsString('/physics/en/login', $this->follow("/physics/$old")[1], $old);
            $new === null || $this->assertLeadsTo($new, $old, $user);
        }
    }

    public function test_the_same_with_index_php_and_with_a_language(): void
    {
        $article = strtr('article/view/{sub}/{gal}', $this->names);
        $page = strtr('/physics/en/article/view/salt/{gal}', $this->names);

        foreach (["/index.php/physics/$article", "/index.php/physics/en/$article", "/physics/en/$article", "/physics/de/$article"] as $old) {
            $this->assertSame([200, $page], $this->follow($old, isScript: str_starts_with($old, '/index.php')), $old);
        }

        $this->assertSame([200, '/physics/fr_CA/about'], $this->follow('/index.php/physics/fr_CA/about', isScript: true));
    }

    public function test_the_same_from_servers_without_path_info(): void
    {
        foreach ([
            '/index.php?journal=physics' => '/physics/en',
            '/index.php?journal=physics&page=about&op=contact' => '/physics/en/about/contact',
            '/index.php?journal=physics&page=article&op=view&path[]={sub}&path[]={gal}' => '/physics/en/article/view/salt/{gal}',
            '/index.php?journal=physics&page=article&op=view&path%5B%5D={sub}' => '/physics/en/article/view/salt',
            '/index.php?journal=physics&page=gateway&op=lockss&year=2025' => '/physics/en/gateway/lockss?year=2025',
        ] as $old => $new) {
            $this->assertSame([200, strtr($new, $this->names)], $this->follow(strtr($old, $this->names), isScript: true), $old);
        }

        $oai = $this->script('GET', '/index.php?journal=physics&page=oai&verb=ListRecords&metadataPrefix=oai_dc')->assertStatus(301);
        $this->assertSame('http://localhost/physics/oai?verb=ListRecords&metadataPrefix=oai_dc', $oai->headers->get('Location'));

        // Only the front page itself is asked for in this way.
        $this->script('GET', '/index.php/physics/search?journal=other')->assertRedirect('http://localhost/physics/search?journal=other');
        $this->script('GET', '/index.php?journal[]=physics')->assertRedirect('http://localhost/?journal[]=physics');
        $this->script('GET', '/index.php?journal=//example.org')->assertRedirectContains('http://localhost/');
    }

    public function test_harvesters_can_still_post_to_the_old_address(): void
    {
        $answer = $this->script('POST', '/index.php/physics/oai', 'verb=Identify')->assertOk();

        $this->assertStringContainsString('<baseURL>http://localhost/physics/oai</baseURL>', $answer->getContent());
    }

    public function test_the_file_of_an_earlier_version_leads_to_the_article(): void
    {
        $first = Publication::query()->findOrFail($this->names['{version}']);
        $second = $first->replicate(['publication_id'])->fill(['version_minor' => 1]);
        $second->save();
        $second->update(['title' => ['en' => 'Better'], 'url_path' => 'salt']);
        $first->submission->update(['current_publication_id' => $second->id]);

        $this->assertLeadsTo('article/view/salt', 'article/view/{sub}/{gal}');
        $this->assertLeadsTo('article/view/salt', 'article/download/{sub}/{gal}');
        $this->assertLeadsTo('article/view/{sub}/version/{version}/{gal}', 'article/view/{sub}/version/{version}/{gal}');

        $first->update(['status' => 1]);
        $this->visit(strtr('/physics/en/article/view/salt/{gal}', $this->names))->assertNotFound();
    }

    public function test_files_are_the_same_in_every_language(): void
    {
        $this->visit(strtr('/physics/article/download/salt/{gal}', $this->names))->assertOk();
        $this->visit(strtr('/physics/fr_CA/article/download/salt/{gal}', $this->names))->assertOk();
    }

    public function test_library_files_for_everybody(): void
    {
        $file = LibraryFile::factory()->for($this->journal)->create(['public_access' => true]);
        Storage::disk('local')->put($file->path(), 'x');

        $this->assertLeadsTo("libraryFiles/downloadPublic/$file->id", "libraryFiles/downloadPublic/$file->id");
    }

    public function test_what_was_never_there_is_not_found(): void
    {
        foreach (['article/view/999', 'article/viewArticle/999', 'issue/viewIssue/999', 'gateway/plugin/Other/atom', 'gateway/plugin/WebFeedGatewayPlugin', 'article/other/{sub}', 'nothing', 'about/nothing'] as $path) {
            $this->assertSame(404, $this->follow('/physics/'.strtr($path, $this->names))[0], $path);
        }

        // Neither the site nor a journal, so it leads nowhere.
        foreach (['/mailto:x/login/index', '/%23x/search/titles', '/x%0D%0Ay/about/index', '/x%00/robots.txt'] as $address) {
            $this->get("http://localhost$address")->assertNotFound();
        }
    }

    private function assertLeadsTo(string $new, string $old, ?User $as = null): void
    {
        [$status, $path] = $this->follow(rtrim('/physics/'.strtr($old, $this->names), '/'), $as);
        // Files have the same address in all languages.
        $path = preg_replace('~^/physics(/en)?/?~', '', $path);

        $this->assertSame([str_ends_with($old, '/999999') ? 404 : 200, strtr($new, $this->names)], [$status, $path], $old);
    }

    /** @return array{int, string} the status and the address at the end, which has to be after three steps at most */
    private function follow(string $url, ?User $as = null, bool $isScript = false): array
    {
        for ($step = 0; $step < 4; $step++) {
            $response = $isScript && $step === 0 ? $this->script('GET', $url) : $this->visit("http://localhost$url", $as);

            if (! $response->isRedirect()) {
                return [$response->getStatusCode(), $url];
            }

            $target = (string) $response->headers->get('Location');
            $this->assertStringStartsWith('http://localhost/', $target);
            $url = substr($target, strlen('http://localhost'));
        }

        $this->fail("$url leads on and on.");
    }

    /** As a server asks PHP for /index.php. */
    private function script(string $method, string $url, string $body = ''): TestResponse
    {
        $this->app->forgetScopedInstances();

        return $this->call($method, "http://localhost$url", server: [
            'SCRIPT_NAME' => '/index.php', 'SCRIPT_FILENAME' => '/index.php', 'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
        ], content: $body);
    }

    private function galley(Publication $article): Galley
    {
        Storage::disk('local')->put('journals/1/salt.pdf', '%PDF');
        $file = SubmissionFile::factory()->inStage(FileStage::Galley)->create([
            'submission_id' => $article->submission_id,
            'file_id' => StoredFile::factory()->create(['path' => 'journals/1/salt.pdf', 'mimetype' => 'application/pdf'])->file_id,
        ]);

        return Galley::factory()->for($article)->create(['label' => 'PDF', 'submission_file_id' => $file->submission_file_id, 'url_path' => null]);
    }
}
