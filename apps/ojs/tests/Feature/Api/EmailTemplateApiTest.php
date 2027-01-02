<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Enums\Role;
use Pkp\Core\Installation\EmailTexts;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\EmailTemplate;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class EmailTemplateApiTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->journal = Journal::factory()->create();
        $this->url = "/api/v2/journals/{$this->journal->path}/emailTemplates";
        app(EmailTexts::class)->install(['en', 'fr_CA']);
    }

    public function test_the_emails_are_described(): void
    {
        $this->actAs(Role::Manager);
        $url = "/api/v2/journals/{$this->journal->path}/emails";

        $this->getJson($url)->assertOk()->assertJsonCount(68, 'data');
        $response = $this->getJson("$url/REVIEW_REQUEST")->assertOk()->assertJson(['data' => [
            'key' => 'REVIEW_REQUEST',
            'name' => __('mailable.reviewRequest.name'),
            'groups' => ['review'],
            'sentBy' => ['sectionEditor'],
            'sentTo' => ['reviewer'],
            'allowsAdditionalTemplates' => true,
        ]]);
        $this->assertContains(
            ['name' => 'submissionTitle', 'description' => __('emailTemplate.variable.submission.submissionTitle')],
            $response->json('data.variables'),
        );

        $this->getJson("$url/NO_SUCH_EMAIL")->assertNotFound();
        $this->journal->update(['submission_acknowledgement' => 'off']);
        $this->getJson("$url/SUBMISSION_ACK")->assertNotFound();
    }

    public function test_a_changed_text_replaces_the_installed_one_until_it_is_reset(): void
    {
        $this->actAs(Role::Manager);
        $installed = $this->getJson("$this->url/REVIEW_REQUEST")->assertOk()->assertJsonPath('data.isCustomized', false)->json('data.subject');

        $this->patchJson("$this->url/REVIEW_REQUEST", ['subject' => ['en' => 'Please review']])->assertOk()
            ->assertJsonPath('data.isCustomized', true)
            // The languages are in no order.
            ->assertJsonPath('data.subject', fn (array $subject) => $subject == [...$installed, 'en' => 'Please review'])
            ->assertJsonPath('data.can', ['update' => true, 'delete' => true]);

        $this->patchJson("$this->url/REVIEW_REQUEST", ['subject' => ['en' => null]])->assertUnprocessable()->assertJsonValidationErrors('subject.en');
        $this->assertSame(1, EmailTemplate::query()->count());

        $this->deleteJson("$this->url/REVIEW_REQUEST")->assertNoContent();
        $this->getJson("$this->url/REVIEW_REQUEST")->assertOk()->assertJsonPath('data.isCustomized', false);
        $this->deleteJson("$this->url/REVIEW_REQUEST")->assertNotFound();
    }

    public function test_a_language_that_was_emptied_stays_empty(): void
    {
        $this->actAs(Role::Manager);
        $english = $this->getJson("$this->url/REVIEW_REQUEST")->assertOk()->json('data.subject.en');

        $this->patchJson("$this->url/REVIEW_REQUEST", ['subject' => ['fr_CA' => null]])->assertOk();
        $this->getJson("$this->url/REVIEW_REQUEST")->assertOk()->assertJsonPath('data.subject', fn (array $subject) => $subject == ['en' => $english, 'fr_CA' => '']);
        // The email is in a language that has all of it.
        $this->assertSame('en', EmailTemplate::inUse('REVIEW_REQUEST', $this->journal)->bestLocale('fr_CA'));

        $this->deleteJson("$this->url/REVIEW_REQUEST")->assertNoContent();
        $this->assertSame('fr_CA', EmailTemplate::inUse('REVIEW_REQUEST', $this->journal)->bestLocale('fr_CA'));
    }

    public function test_an_email_can_have_more_texts(): void
    {
        $this->actAs(Role::Manager);
        $input = ['alternateTo' => 'REVIEW_REQUEST', 'name' => ['en' => 'Ask kindly'], 'subject' => ['en' => 'Would you?'], 'body' => ['en' => '<p>Please</p>']];

        $this->postJson($this->url, $input)->assertCreated()->assertJson(['data' => ['key' => 'ASK_KINDLY', 'alternateTo' => 'REVIEW_REQUEST', 'userGroupIds' => null]]);
        $this->postJson($this->url, $input)->assertCreated()->assertJsonPath('data.key', 'ASK_KINDLY_2');

        $this->assertSame(
            ['REVIEW_REQUEST', 'ASK_KINDLY', 'ASK_KINDLY_2'],
            $this->getJson("$this->url?email=REVIEW_REQUEST")->assertOk()->json('data.*.key'),
        );

        $this->patchJson("$this->url/ASK_KINDLY", ['body' => ['en' => null]])->assertUnprocessable()->assertJsonValidationErrors(['body.en']);
        $this->deleteJson("$this->url/ASK_KINDLY")->assertNoContent();
        $this->getJson("$this->url/ASK_KINDLY")->assertNotFound();
    }

    public function test_input_is_validated(): void
    {
        $this->actAs(Role::Manager);
        $foreignGroup = UserGroup::factory()->create();

        $this->postJson($this->url, ['alternateTo' => 'REVIEW_ACK', 'name' => ['de' => 'x'], 'subject' => ['en' => 'x'], 'userGroupIds' => [$foreignGroup->id], 'key' => 'x'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['alternateTo', 'name', 'name.en', 'body', 'userGroupIds.0', 'key']);
        $this->patchJson("$this->url/REVIEW_REQUEST", ['alternateTo' => 'REVIEW_ACK'])->assertUnprocessable();
        $this->patchJson("$this->url/NO_SUCH_EMAIL", ['subject' => ['en' => 'x']])->assertNotFound();
    }

    public function test_the_list_can_be_filtered(): void
    {
        $this->actAs(Role::Manager);
        $this->patchJson("$this->url/REVIEW_REQUEST", ['subject' => ['en' => 'Zebra crossing']])->assertOk();

        $this->assertSame(['REVIEW_REQUEST'], $this->getJson("$this->url?search=crossing zebra")->assertOk()->json('data.*.key'));
        $this->assertSame(['REVIEW_REQUEST'], $this->getJson("$this->url?isCustomized=1")->json('data.*.key'));
        $this->getJson("$this->url?perPage=10&page=7")->assertOk()->assertJsonCount(8, 'data')->assertJsonPath('meta.total', 68);
    }

    public function test_a_template_can_be_for_some_user_groups_only(): void
    {
        $this->actAs(Role::Manager);
        $editor = User::factory()->create();
        $group = $this->giveRole($editor, Role::SectionEditor, $this->journal);

        $this->patchJson("$this->url/REVIEW_REQUEST", ['userGroupIds' => [$group->id]])->assertOk()->assertJsonPath('data.userGroupIds', [$group->id]);
        $this->patchJson("$this->url/REVIEW_REMIND", ['userGroupIds' => []])->assertOk()->assertJsonPath('data.userGroupIds', []);

        Sanctum::actingAs($editor->fresh());
        $this->getJson("$this->url/REVIEW_REQUEST")->assertOk()->assertJsonPath('data.can', ['update' => false, 'delete' => false]);
        $this->getJson("$this->url/REVIEW_REMIND")->assertNotFound();
        $this->getJson("$this->url?email=REVIEW_REMIND")->assertOk()->assertJsonCount(0, 'data');

        $this->actAs(Role::SectionEditor);
        $this->getJson("$this->url/REVIEW_REQUEST")->assertNotFound();

        $this->actAs(Role::Manager);
        $this->patchJson("$this->url/REVIEW_REMIND", ['userGroupIds' => null])->assertOk()->assertJsonPath('data.userGroupIds', null);
    }

    public function test_all_templates_can_be_reset(): void
    {
        $this->actAs(Role::Manager);
        $this->patchJson("$this->url/REVIEW_REQUEST", ['subject' => ['en' => 'Changed']])->assertOk();
        $this->template('KIND', 'REVIEW_REQUEST');
        $foreign = EmailTemplate::factory()->create(['email_key' => 'REVIEW_REQUEST', 'alternate_to' => null]);

        $this->postJson("$this->url/reset")->assertOk()->assertExactJson(['data' => ['keys' => ['REVIEW_REQUEST']]]);
        $this->getJson("$this->url/KIND")->assertOk();
        $this->postJson("$this->url/reset", ['deleteAdditional' => true])->assertOk()->assertExactJson(['data' => ['keys' => ['KIND']]]);
        $this->assertSame([$foreign->id], EmailTemplate::query()->pluck('email_id')->all());
    }

    public function test_permissions(): void
    {
        $this->getJson($this->url)->assertUnauthorized();

        $this->actAs(Role::SectionEditor);
        $this->getJson($this->url)->assertOk();
        $this->postJson($this->url, [])->assertForbidden();
        $this->patchJson("$this->url/REVIEW_REQUEST", [])->assertForbidden();
        $this->deleteJson("$this->url/REVIEW_REQUEST")->assertForbidden();
        $this->postJson("$this->url/reset")->assertForbidden();
        $this->getJson("/api/v2/journals/{$this->journal->path}/emails")->assertForbidden();

        $this->actAs(Role::Author);
        $this->getJson($this->url)->assertForbidden();
    }

    public function test_templates_of_another_journal_are_not_found(): void
    {
        $this->actAs(Role::Manager);
        EmailTemplate::factory()->create(['email_key' => 'FOREIGN', 'alternate_to' => 'REVIEW_REQUEST']);

        $this->getJson("$this->url/FOREIGN")->assertNotFound();
        $this->patchJson("$this->url/FOREIGN", ['subject' => ['en' => 'x']])->assertNotFound();
        $this->deleteJson("$this->url/FOREIGN")->assertNotFound();
    }

    public function test_the_list_does_not_query_per_template(): void
    {
        $this->actAs(Role::Manager);

        foreach (range(1, 8) as $i) {
            $this->template("KIND_$i", 'REVIEW_REQUEST');
        }

        DB::enableQueryLog();
        $this->getJson("$this->url?perPage=100")->assertOk()->assertJsonCount(76, 'data');

        $this->assertLessThanOrEqual(11, count(DB::getQueryLog()));
    }

    private function actAs(Role $role): void
    {
        Sanctum::actingAs($this->userWithRole($role, $this->journal));
    }

    private function template(string $key, string $alternateTo): void
    {
        EmailTemplate::factory()->create([
            'context_id' => $this->journal->id, 'email_key' => $key, 'alternate_to' => $alternateTo,
            'name' => ['en' => $key], 'subject' => ['en' => $key], 'body' => ['en' => $key],
        ]);
    }
}
