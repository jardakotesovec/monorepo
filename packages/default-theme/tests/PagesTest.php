<?php

namespace DefaultTheme\Tests;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\TestWith;
use Pkp\Core\Enums\Role;
use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Fields\Field;
use Pkp\Core\Fields\FieldType;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Highlight;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Models\UserGroupMembership;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;
use Pkp\Core\Website\Themes;

/** The pages that all three applications have. */
final class PagesTest extends TestCase
{
    use RefreshDatabase;

    private const array PAGES = [
        '' => 'pkp_page_index pkp_op_index',
        '/about' => 'page_about',
        '/about/contact' => 'page_contact',
        '/about/submissions' => 'page_submissions',
        '/about/editorialMasthead' => 'page_masthead',
        '/about/editorialHistory' => 'page_masthead',
        '/about/privacy' => 'page_privacy',
        '/about/aboutThisPublishingSystem' => 'page_about_publishing_system',
        '/information/readers' => 'page_information',
        '/announcement' => 'page_announcements',
        '/our-page' => 'pkp_page_our-page',
        '/login' => 'page_login',
        '/login/lostPassword' => 'page_lost_password',
        '/user/register' => 'page_register',
        '/orcid/about' => 'page_message',
    ];

    private Context $context;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSite()->update(['theme_plugin_path' => 'default', 'about' => ['en' => '<p>Many of them.</p>']]);
        $this->context = Context::factory()->create([
            'path' => 'moss',
            'name' => ['en' => 'Moss & <Fern>'],
            'theme_plugin_path' => 'default',
            'enable_announcements' => true,
            'num_announcements_homepage' => 2,
            'description' => ['en' => '<p>About <em>small</em> plants.</p>'],
            'about' => ['en' => '<p>Since 1900.</p>'],
            'privacy_statement' => ['en' => '<p>We tell nobody.</p>'],
            'reader_information' => ['en' => '<p>Read it all.</p>'],
            'homepage_image' => ['en' => ['uploadName' => 'moss.png', 'altText' => 'A green stone', 'width' => 900, 'height' => 300]],
        ]);
        Announcement::factory()->count(3)->create(['assoc_id' => $this->context->id]);
        Highlight::factory()->for($this->context)->create(['title' => ['en' => 'Look here']]);
        NavigationMenuItem::factory()->for($this->context)->create(['path' => 'our-page', 'title' => ['en' => 'Our page']]);
    }

    public function test_every_page_answers_with_every_option(): void
    {
        foreach ([[], ...$this->choices()] as $options) {
            $this->choose($options);

            foreach (self::PAGES as $page => $class) {
                $this->app->forgetScopedInstances();
                $answer = $this->get("/moss$page");
                $this->assertSame(200, $answer->status(), "/moss$page with ".json_encode($options));
                $this->assertTrue(str_contains($answer->getContent(), $class), "/moss$page has $class");
            }
        }
    }

    public function test_the_pages_of_the_site_answer(): void
    {
        // With one only, its home page is that of the site.
        Context::factory()->create(['path' => 'fern', 'name' => ['en' => 'Fern & Co'], 'context_thumbnail' => ['en' => ['uploadName' => 'fern.png', 'altText' => '']]]);

        foreach (['/', '/index/en/login', '/index/en/user/register', '/index/en/about/aboutThisPublishingSystem', '/index/en/orcid/about'] as $page) {
            $this->app->forgetScopedInstances();
            $this->get($page)->assertOk()->assertSee('pkp_structure_page');
        }

        $this->get('/')->assertSee('Many of them.')->assertSee('Moss &amp; &lt;Fern&gt;', false)
            // The picture is a link, which needs a name.
            ->assertSee('alt="Fern &amp; Co"', false);
        $this->get('/index')->assertRedirect('http://localhost')->assertStatus(301);
    }

    public function test_languages_begin_with_a_small_letter_where_they_do_so_in_a_text(): void
    {
        $this->context->update(['supported_locales' => ['fr_CA', 'pt', 'pt_BR', 'en'], 'sidebar' => ['languagetoggleblockplugin']]);

        $this->get('/moss')->assertOk()->assertSeeInOrder(['block_language', '>English<', '>français<', '>português<', '>português (Brasil)<'], false);
    }

    public function test_an_address_without_a_page_has_the_look_of_the_context(): void
    {
        $this->get('/moss/nothing/here')->assertNotFound()->assertSee('pkp_structure_page');
    }

    public function test_the_font_and_the_colour_are_variables(): void
    {
        $this->choose(['typography' => 'lora_openSans', 'base_colour' => '#f0e68c']);

        $this->get('/moss')
            ->assertSee('--font:"Open Sans", sans-serif;--font-heading:Lora, serif;--base-colour:#f0e68c;--base-colour-text:rgba(0, 0, 0, 0.84);', false);
    }

    public function test_text_on_a_dark_colour_is_white(): void
    {
        $this->choose(['base_colour' => '#1E6292']);

        $this->get('/moss')->assertSee('--base-colour-text:#fff;', false);
    }

    public function test_the_picture_of_the_home_page_is_above_the_text_or_in_the_header(): void
    {
        $this->get('/moss')->assertSee('alt="A green stone"', false)->assertDontSee('no-repeat url(');

        $this->choose(['use_homepage_image_as_header' => true]);
        $this->get('/moss')->assertDontSee('A green stone')->assertSee('.pkp_structure_head { background: center / cover no-repeat url(', false);
    }

    public function test_the_custom_tags_are_only_on_pages_for_readers(): void
    {
        $this->context->update(['custom_headers' => ['en' => '<meta name="ours" content="yes">']]);

        $this->get('/moss')->assertOk()->assertSee('name="ours"', false);

        foreach (['login', 'login/lostPassword', 'user/register'] as $page) {
            $this->get("/moss/$page")->assertOk()->assertDontSee('name="ours"', false);
        }
    }

    public function test_who_was_invited_reads_how_long_a_password_has_to_be(): void
    {
        $invitation = Invitation::factory()->for($this->context, 'context')->create(['inviter_id' => $this->userWithRole(Role::Manager, $this->context)->id, 'payload' => ['userGroupsToAdd' => [
            ['userGroupId' => UserGroup::factory()->create(['context_id' => $this->context->id])->id, 'dateStart' => now()->toDateString()],
        ]]]);
        $hint = __('user.register.form.passwordLengthRestriction', ['length' => Site::current()->min_password_length]);

        $this->get("/moss/en/invitation/accept?id=$invitation->id&key=invitation-key")->assertOk()->assertSee('name="password"', false)->assertSee($hint);
        // As in version 3 the form to register says it only when a password was too short.
        $this->get('/moss/en/user/register')->assertOk()->assertDontSee($hint);
    }

    public function test_the_home_page_has_the_description_if_the_option_says_so(): void
    {
        $this->get('/moss')->assertDontSee('homepage_about')->assertSee('Look here');

        $this->choose([$this->descriptionOption() => true]);
        $this->get('/moss')->assertSee('homepage_about')->assertSee('<em>small</em>', false);
    }

    /** What the view names and nobody knows would be missing without a word. */
    public function test_every_block_that_a_view_names_is_there(): void
    {
        app(Themes::class)->apply();
        $blocks = collect(app(Extensions::class)->all(HomepageBlock::class))->keyBy(fn (HomepageBlock $block) => $block->key());
        $names = [];

        foreach (app(Themes::class)->of($this->context)->views() as $directory) {
            foreach (File::allFiles($directory) as $file) {
                preg_match_all('/<x-home-block name="([\w-]+)"/', $file->getContents(), $matches);
                array_push($names, ...$matches[1]);
            }
        }

        $this->assertContains('highlights', $names);
        $missing = array_filter($names, fn (string $name) => ! View::exists($blocks->get("homepage-blocks.$name")?->view() ?? 'none'));
        $this->assertSame([], array_values(array_unique($missing)));
    }

    public function test_the_years_of_a_person_have_a_dash(): void
    {
        app(Themes::class)->apply();
        $data = ['user' => User::factory()->make(), 'periods' => [new UserGroupMembership(['date_start' => '2019-03-01'])]];

        $this->blade('<x-masthead-user :$user :$periods />', $data)->assertSee('2019')->assertDontSee('&amp;ndash;', false);
    }

    public function test_every_message_of_its_views_and_options_exists(): void
    {
        $keys = array_merge(...array_map(fn (Field $field) => [$field->label, $field->description, ...array_values($field->options)], $this->offered()));

        foreach (app(Themes::class)->of($this->context)->views() as $directory) {
            foreach (File::allFiles($directory) as $file) {
                preg_match_all("/__\\(\s*'([\w.-]+\w)'\s*[,)]/", $file->getContents(), $matches);
                array_push($keys, ...$matches[1]);
            }
        }

        $this->assertSame([], array_values(array_filter(array_unique(array_filter($keys)), fn (string $key) => ! Lang::has($key, 'en'))));
    }

    public function test_nobody_stays_signed_in_without_asking_for_it(): void
    {
        $this->get('/moss/login')->assertOk()->assertSee('name="remember"', false)->assertDontSee('checked', false);
    }

    #[TestWith(['altcha', 'altcha-widget'])]
    #[TestWith(['recaptcha', 'g-recaptcha'])]
    public function test_the_forms_can_ask_for_proof_of_a_person(string $driver, string $widget): void
    {
        config(['pkp.captcha.driver' => $driver, 'pkp.captcha.altcha.key' => 'secret', 'pkp.captcha.recaptcha.site_key' => 'public', 'pkp.captcha.recaptcha.secret_key' => 'secret']);

        foreach (['/login', '/login/lostPassword', '/user/register'] as $page) {
            $this->assertTrue(str_contains($this->get("/moss$page")->assertOk()->getContent(), $widget), $page);
        }
    }

    public function test_who_registers_agrees_to_the_statement_of_the_context_or_of_the_site(): void
    {
        $this->get('/moss/user/register')->assertSee('name="privacyConsent"', false);
        $this->get('/index/en/user/register')->assertDontSee('name="sitePrivacyConsent"', false);

        $this->createSite()->update(['privacy_statement' => ['en' => '<p>Nobody.</p>']]);
        $this->app->forgetScopedInstances();
        $this->get('/index/en/user/register')->assertSee('name="sitePrivacyConsent"', false);
    }

    public function test_the_list_of_errors_names_the_fields_and_leads_to_them(): void
    {
        $this->from('/moss/user/register')->followingRedirects()->post('/moss/user/register')
            ->assertSee('<a href="#username">'.__('user.profile.form.usernameRequired').'</a>', false)
            ->assertSee('id="username-error"', false);
    }

    /** Below the field it would hide what was entered. */
    public function test_who_cannot_sign_in_reads_it_once(): void
    {
        $page = $this->from('/moss/login')->followingRedirects()->post('/moss/login', ['username' => 'nobody', 'password' => 'wrong'])->assertOk();

        $this->assertSame(1, substr_count($page->getContent(), e(__('user.login.loginError'))));
        $page->assertSee('value="nobody"', false)->assertSee('aria-invalid="true"', false);
    }

    public function test_managers_have_links_to_the_settings(): void
    {
        $this->get('/moss/about')->assertDontSee('cmp_edit_link');

        $this->actingAs($this->userWithRole(Role::Manager, $this->context))->get('/moss/about')->assertSee('cmp_edit_link');
    }

    /** @param array<string, mixed> $options */
    private function choose(array $options): void
    {
        app(PluginManager::class)->settings('default', $this->context)->update($options);
        $this->app->forgetScopedInstances();
    }

    /** @return list<array<string, mixed>> enough of them that each value of each option is once in one */
    private function choices(): array
    {
        $values = collect($this->offered())->mapWithKeys(fn (Field $field) => [$field->name => match ($field->type) {
            FieldType::Boolean => [true, false],
            FieldType::List => array_map(fn (string|int $value) => [(string) $value], array_keys($field->options)),
            default => $field->options === [] ? [$field->default] : array_keys($field->options),
        }]);

        return array_map(
            fn (int $round) => $values->map(fn (array $ofOne) => $ofOne[$round % count($ofOne)])->all(),
            range(0, $values->max(count(...)) - 1),
        );
    }

    private function descriptionOption(): string
    {
        return array_find(array_column($this->offered(), 'name'), fn (string $name) => str_starts_with($name, 'show_description_in_'));
    }

    /** @return list<Field> */
    private function offered(): array
    {
        return app(Themes::class)->optionsOf(app(PluginManager::class)->find('default'), $this->context);
    }
}
