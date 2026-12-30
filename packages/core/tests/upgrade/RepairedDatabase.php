<?php

namespace Pkp\Core\Tests\Upgrade;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Testing\TestCase;

/** What became of the damage that old/damage.php has done. run.sh calls it after UpgradedDatabase. */
final class RepairedDatabase extends TestCase
{
    use DatabaseTransactions;

    /** See OldDatabase. */
    private const int GONE = 990000;

    public function test_a_setting_without_languages_can_be_emptied(): void
    {
        $context = Context::query()->findOrFail(1);
        $this->assertSame('604 555 0100', $context->contact_phone);

        $context->patch(['contact_phone' => null])->save();

        $this->assertNull(Context::query()->findOrFail(1)->contact_phone);
    }

    public function test_a_text_without_a_language_belongs_to_the_main_one(): void
    {
        $context = Context::query()->findOrFail(1);

        $this->assertSame('<p>In no language</p>', $context->about->in($context->primary_locale));
    }

    public function test_lists_of_php_are_read(): void
    {
        $context = Context::query()->findOrFail(1);

        $this->assertContains('userblockplugin', $context->sidebar);
        $this->assertSame(25, $context->items_per_page);
        $this->assertContains($context->primary_locale, $context->supported_form_locales);
        $this->assertContains($context->primary_locale, $context->supported_submission_locales);
    }

    /** Some have another name now. */
    public function test_plugins_have_their_settings(): void
    {
        $plugins = app(PluginManager::class);
        $stored = [
            'google-analytics' => ['google_analytics_site_id' => 'UA-1234-5'],
            'citation-styles' => ['primary_citation_style' => 'ieee', 'enabled_citation_styles' => ['ieee', 'vancouver'], 'publisher_location' => 'Vancouver'],
            'crossref' => ['depositor_name' => 'Rangiroa', 'username' => 'rangi', 'password' => 'of crossref'],
            'paypal' => ['client_id' => 'client', 'secret' => 'of paypal', 'test_mode' => true],
            'announcement-feed' => ['display_page' => 'all', 'recent_items' => 7],
            'datacite' => ['username' => 'data', 'password' => 'of datacite'],
            'doaj' => ['api_key' => 'of doaj'],
            'pubmed' => ['nlm_title' => 'J Pub Knowl'],
        ];
        // Of OMP and OPS some came with a later version, or with none.
        $expected = array_filter(
            array_intersect_key($stored, $plugins->all()),
            fn (string $name) => DB::table('plugin_settings')->where(['plugin_name' => $plugins->find($name)->settingsName, 'context_id' => 1])->where('setting_name', '<>', 'enabled')->exists(),
            ARRAY_FILTER_USE_KEY,
        );

        $this->assertArrayHasKey('google-analytics', $expected);
        config('pkp.app') === 'ojs' && $this->assertCount(count($stored), $expected);

        foreach ($expected as $name => $values) {
            $settings = $plugins->settings($name, 1);
            $this->assertSame($values, array_map($settings->get(...), array_combine(array_keys($values), array_keys($values))), $name);
        }
    }

    public function test_nobody_sees_codes(): void
    {
        foreach (DB::connection()->getSchemaBuilder()->getTableListing(DB::connection()->getSchemaBuilder()->getCurrentSchemaName(), false) as $table) {
            if (str_ends_with($table, '_settings') && DB::connection()->getSchemaBuilder()->hasColumns($table, ['locale', 'setting_value'])) {
                $this->assertSame([], DB::table($table)->where('setting_value', 'like', '##%.%##')->pluck('setting_value')->all(), $table);
            }
        }

        $this->assertNotEmpty(Genre::query()->orderBy('genre_id')->firstOrFail()->name->all());
    }

    public function test_submissions_have_a_version_a_day_and_a_language(): void
    {
        $this->assertNotNull(Submission::query()->findOrFail(4)->currentPublication);
        $this->assertNotEmpty(Submission::query()->findOrFail(3)->locale);
        $this->assertFalse(Publication::query()->whereNull('created_at')->exists());
    }

    public function test_long_texts_are_whole(): void
    {
        // The settings of a press or server have no space for more than 64 KB in MySQL.
        config('pkp.app') === 'ojs' && $this->assertContains(150000, Context::query()->findOrFail(1)->privacy_statement->map(mb_strlen(...))->all());
        $this->assertSame(str_repeat('ž', 32767), DB::table('submission_comments')->where('comment_id', self::GONE + 3)->value('comments'));
    }

    public function test_usage_keeps_its_region(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('metrics_old')) {
            $this->markTestSkipped('This database began with a version that has other tables of usage.');
        }

        $context = Context::query()->findOrFail(1);
        $this->actingAs($this->userWithRole(Role::Manager, $context), 'web')
            ->getJson($this->apiOf($context, 'statistics/publications/regions?startDate=2018-01-01&endDate=2018-01-31'))
            ->assertOk()->assertJson(['data' => [['country' => 'BR', 'region' => 'SP', 'views' => 7]]]);
    }

    public function test_a_role_that_is_gone_is_that_of_a_reader(): void
    {
        $this->assertSame(Role::Reader, UserGroup::query()->findOrFail(self::GONE + 1)->role_id);
    }

    public function test_a_file_that_is_gone_is_not_found(): void
    {
        $file = SubmissionFile::query()->with(['file', 'submission.context'])->orderBy('file_id')->get()->first(fn (SubmissionFile $file) => ! is_file(getenv('FILES_DIR')."/{$file->file->path}"));

        if ($file === null) {
            $this->markTestSkipped('The files of this dump are complete.');
        }

        $context = $file->submission->context;
        $this->actingAs($this->userWithRole(Role::Manager, $context), 'web')
            ->get($this->apiOf($context, "submissions/$file->submission_id/files/$file->id/content"))->assertNotFound();
    }

    public function test_days_that_never_were_are_none(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $this->markTestSkipped('PostgreSQL has never stored such a day.');
        }

        $this->assertSame('2015-01-01', Publication::query()->findOrFail(2)->date_published->toDateString());
        $this->assertFalse(User::query()->whereRaw('year(date_registered) = 0 or year(date_validated) = 0')->exists());
    }
}
