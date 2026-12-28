<?php

namespace Tests\Feature\Api;

use App\Enums\JournalSettingsGroup;
use App\Enums\MetadataRequirement;
use App\Enums\Role;
use App\Extensions\Contracts\DoiRegistrationAgency;
use App\Extensions\Extensions;
use App\Files\Uploads;
use App\Models\Journal;
use App\Models\Site;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Business\FakeAgency;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class JournalSettingsApiTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        Storage::fake('local');
        Storage::fake('public');
        $this->journal = Journal::factory()->create();
        $this->manager = $this->userWithRole(Role::Manager, $this->journal);
        Sanctum::actingAs($this->manager);
    }

    public function test_every_group_can_be_read(): void
    {
        foreach (JournalSettingsGroup::cases() as $group) {
            $this->getJson($this->url($group->value))->assertOk();
        }

        $this->getJson($this->url('unknown'))->assertNotFound();
    }

    public function test_every_setting_is_in_one_group_or_has_a_place_of_its_own(): void
    {
        $grouped = array_merge(...array_map(fn (JournalSettingsGroup $group) => $group->fields(), JournalSettingsGroup::cases()));
        $elsewhere = [
            'is_being_deleted', 'theme_plugin_path',
            'supported_locales', 'supported_form_locales', 'supported_submission_locales', 'supported_submission_metadata_locales',
            'supported_added_submission_locales', 'supported_default_submission_locale',
        ];
        $names = array_column(Journal::fields(), 'name');

        $this->assertSame([], array_diff($names, $grouped, $elsewhere), 'Add new settings to a group.');
        $this->assertSame([], array_diff([...$grouped, ...$elsewhere], $names));
        $this->assertSame($grouped, array_unique($grouped));
    }

    public function test_a_patch_changes_only_what_is_sent(): void
    {
        $this->patchJson($this->url('masthead'), ['acronym' => ['en' => 'PL', 'fr_CA' => 'LP'], 'onlineIssn' => '2049-3630'])->assertOk();

        $this->patchJson($this->url('masthead'), ['acronym' => ['en' => 'PLA']])->assertOk()
            ->assertJson(['data' => ['acronym' => ['en' => 'PLA', 'fr_CA' => 'LP']]])
            ->assertJsonPath('data.onlineIssn', '2049-3630');
        $this->patchJson($this->url('masthead'), ['onlineIssn' => null])->assertOk()->assertJsonPath('data.onlineIssn', null);
    }

    public function test_enums_are_words(): void
    {
        $this->patchJson($this->url('metadata'), ['keywords' => 'required', 'subjects' => 'off'])->assertOk()
            ->assertJsonPath('data.keywords', 'required')
            ->assertJsonPath('data.citations', 'requested');
        $this->patchJson($this->url('metadata'), ['keywords' => 'require'])->assertUnprocessable();
        $this->patchJson($this->url('access'), ['publishingMode' => 'subscription'])->assertOk()->assertJsonPath('data.publishingMode', 'subscription');

        $this->assertSame(MetadataRequirement::Required, $this->journal->fresh()->keywords);
    }

    public function test_a_group_takes_only_its_own_settings(): void
    {
        $this->patchJson($this->url('contact'), ['itemsPerPage' => 10])->assertUnprocessable()->assertJsonValidationErrors('itemsPerPage');
        $this->patchJson($this->url('masthead'), ['name' => ['de' => 'Physik']])->assertUnprocessable();
        $this->patchJson($this->url('masthead'), ['path' => 'other'])->assertUnprocessable();
    }

    public function test_what_a_journal_needs_cannot_be_emptied(): void
    {
        $this->patchJson($this->url('masthead'), ['name' => ['en' => '']])->assertUnprocessable()->assertJsonValidationErrors('name.en');
        $this->patchJson($this->url('contact'), ['contactEmail' => ''])->assertUnprocessable();
        $this->patchJson($this->url('contact'), ['contactEmail' => 'nobody'])->assertUnprocessable();
        $this->patchJson($this->url('contact'), ['contactName' => 'Ada'])->assertOk();
    }

    public function test_an_image_is_uploaded_replaced_and_deleted(): void
    {
        $first = $this->patchJson($this->url('appearance'), ['pageHeaderLogoImage' => ['en' => ['uploadId' => $this->upload('logo.png'), 'altText' => 'Logo']]])
            ->assertOk()->json('data.pageHeaderLogoImage.en');
        $this->assertSame(['logo.png', 10, 'Logo'], [$first['name'], $first['width'], $first['altText']]);
        $this->assertCount(1, $this->publicFiles());

        $this->travel(1)->seconds();
        $second = $this->patchJson($this->url('appearance'), ['pageHeaderLogoImage' => ['en' => ['uploadId' => $this->upload('new.png')]]])
            ->assertOk()->json('data.pageHeaderLogoImage.en');
        $this->assertNotSame($first['url'], $second['url']);
        $this->assertCount(1, $this->publicFiles());

        $this->patchJson($this->url('appearance'), ['pageHeaderLogoImage' => ['en' => ['altText' => 'Our logo']]])
            ->assertOk()->assertJsonPath('data.pageHeaderLogoImage.en.altText', 'Our logo')->assertJsonPath('data.pageHeaderLogoImage.en.url', $second['url']);

        $this->patchJson($this->url('appearance'), ['pageHeaderLogoImage' => ['en' => null]])->assertOk()->assertJsonPath('data.pageHeaderLogoImage', []);
        $this->assertSame([], $this->publicFiles());
        Storage::disk('local')->assertDirectoryEmpty('temp');
    }

    public function test_only_images_and_style_sheets_of_the_user_are_taken(): void
    {
        $foreign = app(Uploads::class)->add(UploadedFile::fake()->image('logo.png', 10, 10), User::factory()->create())->id;
        $css = $this->upload('style.css', 'body { color: black }');

        // Its beginning is right, the picture is not there.
        $damaged = $this->upload('cut.png', substr(UploadedFile::fake()->image('logo.png', 60, 60)->getContent(), 0, 100));

        foreach ([$foreign, $css, $damaged, 999999] as $id) {
            $this->patchJson($this->url('appearance'), ['favicon' => ['en' => ['uploadId' => $id]]])->assertUnprocessable()->assertJsonValidationErrors('favicon.en.uploadId');
        }

        $this->patchJson($this->url('appearance'), ['styleSheet' => ['uploadId' => $this->upload('logo.png')]])->assertUnprocessable();
        $this->patchJson($this->url('appearance'), ['styleSheet' => ['uploadId' => $css]])->assertOk()->assertJsonPath('data.styleSheet.name', 'style.css');
        $this->assertStringEndsWith('.css', $this->publicFiles()[0]);
        $this->patchJson($this->url('appearance'), ['styleSheet' => null])->assertOk()->assertJsonPath('data.styleSheet', null);
        $this->assertSame([], $this->publicFiles());
    }

    public function test_another_copyright_holder_needs_a_name(): void
    {
        $url = $this->url('license');
        $this->patchJson($url, ['copyrightHolderType' => 'other'])->assertJsonValidationErrors('copyrightHolderOther.en');
        $this->patchJson($url, ['copyrightHolderType' => 'other', 'copyrightHolderOther' => ['en' => 'Example Society']])->assertOk();
        $this->patchJson($url, ['licenseTerms' => ['en' => 'Use it.']])->assertOk();
        $this->patchJson($url, ['copyrightHolderOther' => null])->assertJsonValidationErrors('copyrightHolderOther.en');
        $this->patchJson($url, ['copyrightHolderType' => 'author', 'copyrightHolderOther' => null])->assertOk();
    }

    public function test_dois_need_what_they_are_made_of(): void
    {
        // The page of the DOIs asks for the prefix. New journals begin without.
        $this->patchJson($this->url('dois'), ['enableDois' => true, 'doiPrefix' => null, 'doiVersioning' => true])->assertOk();
        $this->patchJson($this->url('dois'), ['doiPrefix' => '10.1234'])->assertOk();
        $this->patchJson($this->url('dois'), ['doiPrefix' => '11.1234'])->assertUnprocessable();

        $this->patchJson($this->url('dois'), ['doiSuffixType' => 'customPattern', 'enabledDoiTypes' => ['publication', 'issue']])
            ->assertUnprocessable()->assertJsonValidationErrors(['doiPublicationSuffixPattern', 'doiIssueSuffixPattern'])->assertJsonMissingValidationErrors('doiRepresentationSuffixPattern');
        $this->patchJson($this->url('dois'), ['doiSuffixType' => 'customId', 'doiCreationTime' => 'immediateCreationTime'])
            ->assertUnprocessable()->assertJsonValidationErrors('doiCreationTime');
    }

    public function test_the_orcid_secret_is_never_shown(): void
    {
        $this->patchJson($this->url('orcid'), ['orcidEnabled' => true])->assertUnprocessable()->assertJsonValidationErrors(['orcidApiType', 'orcidClientId', 'orcidClientSecret']);

        $response = $this->patchJson($this->url('orcid'), [
            'orcidEnabled' => true, 'orcidApiType' => 'memberSandbox', 'orcidClientId' => 'APP-1', 'orcidClientSecret' => 'very-secret',
        ])->assertOk()->assertJsonPath('data.hasOrcidClientSecret', true);

        $this->assertStringNotContainsString('very-secret', $response->content());
        $this->assertStringNotContainsString('very-secret', $this->getJson($this->url('orcid'))->content());
        $this->assertSame('very-secret', $this->journal->fresh()->orcid_client_secret);
        $this->assertDatabaseMissing('journal_settings', ['setting_value' => 'very-secret']);
    }

    public function test_orcid_of_the_site_cannot_be_changed_in_a_journal(): void
    {
        $this->getJson($this->url('orcid'))->assertJsonPath('data.siteOrcidClientId', null);
        Site::current()->update(['orcid_enabled' => true, 'orcid_client_id' => 'APP-SITE']);

        $this->getJson($this->url('orcid'))->assertJsonPath('data.siteOrcidClientId', 'APP-SITE');
        $this->patchJson($this->url('orcid'), ['orcidClientId' => 'X'])->assertUnprocessable();
        $this->patchJson($this->url('orcid'), ['orcidEnabled' => true])->assertUnprocessable();
        $this->patchJson($this->url('orcid'), ['orcidCity' => 'Vancouver'])->assertOk()->assertJsonPath('data.isManagedBySite', true);
    }

    public function test_a_journal_collects_no_more_than_the_site_allows(): void
    {
        $this->patchJson($this->url('statistics'), ['enableGeoUsageStats' => 'country'])->assertUnprocessable();
        Site::current()->update(['enable_geo_usage_stats' => 'country+region']);

        // What counts until the journal chooses.
        $this->getJson($this->url('statistics'))->assertJsonPath('data.enableGeoUsageStats', 'country+region')->assertJsonPath('data.enableInstitutionUsageStats', false);
        $this->patchJson($this->url('statistics'), ['enableGeoUsageStats' => 'disabled'])->assertOk()->assertJsonPath('data.enableGeoUsageStats', 'disabled');
        $this->patchJson($this->url('statistics'), ['enableGeoUsageStats' => 'country+region'])->assertOk();
        $this->patchJson($this->url('statistics'), ['enableGeoUsageStats' => 'country+region+city'])->assertUnprocessable();
        $this->patchJson($this->url('statistics'), ['enableInstitutionUsageStats' => true])->assertUnprocessable();
        $this->patchJson($this->url('statistics'), ['enableInstitutionUsageStats' => false, 'isSushiApiPublic' => true])->assertOk();
    }

    public function test_what_there_is_to_choose_from_comes_with_the_settings(): void
    {
        $this->getJson($this->url('statistics'))->assertOk()
            ->assertJson(['data' => ['availableGeoLevels' => ['disabled'], 'hasInstitutionStatistics' => false, 'hasPublicSushiApi' => true]]);
        Site::current()->update(['enable_geo_usage_stats' => 'country+region', 'enable_institution_usage_stats' => true]);
        $this->getJson($this->url('statistics'))
            ->assertJson(['data' => ['availableGeoLevels' => ['disabled', 'country', 'country+region'], 'hasInstitutionStatistics' => true]]);

        $emails = $this->getJson($this->url('emails'))->assertOk()->assertJsonPath('data.canSetEnvelopeSender', false)->json('data.signatureVariables');
        $this->assertContains('contextName', array_column($emails, 'name'));
        $this->assertNotContains('contextSignature', array_column($emails, 'name'));

        $payments = $this->getJson($this->url('payments'))->assertOk()->json('data');
        $this->assertContains('ManualPayment', array_column($payments['paymentMethods'], 'name'));
        $this->assertContains(['code' => 'CZK', 'name' => 'Czech Koruna'], $payments['currencies']);
        $this->assertNotContains('CSK', array_column($payments['currencies'], 'code'));
    }

    public function test_only_what_is_installed_can_be_chosen(): void
    {
        $this->patchJson($this->url('payments'), ['paymentPluginName' => 'Other'])->assertUnprocessable()->assertJsonValidationErrors('paymentPluginName');
        $this->patchJson($this->url('payments'), ['paymentPluginName' => 'ManualPayment', 'currency' => 'CZK'])->assertOk();
        $this->patchJson($this->url('dois'), ['registrationAgency' => 'nobody'])->assertUnprocessable()->assertJsonValidationErrors('registrationAgency');
        $this->patchJson($this->url('dois'), ['registrationAgency' => null])->assertOk();
    }

    public function test_an_agency_limits_the_types_of_dois(): void
    {
        app(Extensions::class)->add(DoiRegistrationAgency::class, FakeAgency::class);
        // The last one is from a version before.
        $this->journal->forceFill(['doi_prefix' => '10.1234', 'enabled_doi_types' => ['representation', 'publication', 'authorResponse']])->save();
        $this->getJson($this->url('dois'))->assertJsonPath('data.enabledDoiTypes', ['representation', 'publication']);
        $this->patchJson($this->url('dois'), ['registrationAgency' => app(FakeAgency::class)->name()])->assertOk()
            ->assertJsonPath('data.registrationAgencies', [['name' => 'fake', 'title' => 'Fake agency', 'types' => ['publication', 'issue'], 'plugin' => null, 'problems' => []]])
            ->assertJsonPath('data.enabledDoiTypes', ['publication']);

        $this->patchJson($this->url('dois'), ['enabledDoiTypes' => ['peerReview']])->assertUnprocessable()->assertJsonValidationErrors('enabledDoiTypes');
        $this->patchJson($this->url('dois'), ['enabledDoiTypes' => ['publication']])->assertOk();

        // Its plugin was switched off.
        $this->journal->forceFill(['registration_agency' => 'gone'])->save();
        $this->getJson($this->url('dois'))->assertJsonPath('data.registrationAgency', null);
    }

    public function test_archiving_tells_that_the_networks_cannot_sign_in(): void
    {
        $this->getJson($this->url('archiving'))->assertJsonPath('data.isClosedToVisitors', false);
        $this->journal->update(['restrict_site_access' => true]);
        $this->getJson($this->url('archiving'))->assertJsonPath('data.isClosedToVisitors', true);
        $this->journal->update(['restrict_site_access' => false, 'enabled' => false]);
        $this->getJson($this->url('archiving'))->assertJsonPath('data.isClosedToVisitors', true);
    }

    public function test_only_administrators_limit_bulk_emails(): void
    {
        $group = $this->giveRole(User::factory()->create(), Role::Reader, $this->journal);
        $foreign = $this->giveRole(User::factory()->create(), Role::Reader, Journal::factory()->create());

        $this->patchJson($this->url('emails'), ['disableBulkEmailUserGroups' => [$group->id]])->assertUnprocessable();
        Sanctum::actingAs($this->userWithRole(Role::SiteAdmin, null));
        $this->patchJson($this->url('emails'), ['disableBulkEmailUserGroups' => [$group->id]])->assertOk();
        $this->patchJson($this->url('emails'), ['disableBulkEmailUserGroups' => [$foreign->id]])->assertUnprocessable();
    }

    public function test_several_addresses_get_a_copy_of_acknowledgements(): void
    {
        $this->patchJson($this->url('emails'), ['copySubmissionAckAddress' => 'a@example.org, b@example.org', 'submissionAcknowledgement' => 'off'])->assertOk();
        $this->patchJson($this->url('emails'), ['copySubmissionAckAddress' => 'a@example.org, b'])->assertUnprocessable();
    }

    public function test_only_who_may_change_settings_sees_them(): void
    {
        $refused = [
            $this->userWithRole(Role::SectionEditor, $this->journal),
            $this->userWithRole(Role::Manager, $this->journal, ['permit_settings' => false]),
            $this->userWithRole(Role::Manager, Journal::factory()->create()),
        ];

        foreach ($refused as $user) {
            Sanctum::actingAs($user);
            $this->getJson($this->url('contact'))->assertForbidden();
            $this->patchJson($this->url('contact'), ['contactName' => 'X'])->assertForbidden();
        }
    }

    public function test_saving_many_settings_takes_few_queries(): void
    {
        DB::enableQueryLog();
        $this->patchJson($this->url('review'), ['numWeeksPerResponse' => 1, 'numWeeksPerReview' => 2, 'showEnsuringLink' => true])->assertOk();

        $writes = array_filter(DB::getQueryLog(), fn (array $query) => ! str_starts_with($query['query'], 'select'));
        $this->assertCount(1, $writes);
    }

    private function url(string $group): string
    {
        return "/api/v2/journals/{$this->journal->path}/settings/$group";
    }

    private function upload(string $name, ?string $content = null): int
    {
        $file = $content === null ? UploadedFile::fake()->image($name, 10, 10) : UploadedFile::fake()->createWithContent($name, $content);

        return app(Uploads::class)->add($file, $this->manager)->id;
    }

    /** @return list<string> */
    private function publicFiles(): array
    {
        return Storage::disk('public')->files("journals/{$this->journal->id}");
    }
}
