<?php

namespace Pkp\Core\Tests\Upgrade;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Testing\PendingCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Jobs\DeleteContextJob;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\InstalledVersion;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Testing\BeginsWithVersion3;
use Pkp\Core\Testing\TestCase;
use Pkp\Core\Upgrade\Baseline;
use Pkp\Core\Upgrade\Census;
use Pkp\Core\Website\CustomPage;

final class UpgradeCommandTest extends TestCase
{
    use BeginsWithVersion3;

    protected function examplePlugins(): array
    {
        return [__DIR__.'/../fixtures/themes'];
    }

    public function test_it_upgrades_a_database_of_36(): void
    {
        $this->upgrade()->assertSuccessful()->expectsOutputToContain('0 submissions to read');

        $this->assertSame('4.0.0.0', InstalledVersion::current()->number());
        $this->assertSame(1, InstalledVersion::query()->ofApplication()->where('current', true)->count());
        $this->assertTrue(Schema::hasTable('scheduled_tasks'));
        $this->assertDatabaseEmpty('sessions');
        $this->assertSame('Our site', Site::current()->title->in('en'));
        $this->assertTrue(DB::table('email_templates_default_data')->where('locale', 'fr_CA')->exists());

        $contexts = Context::query()->orderBy('path')->get();
        $this->assertSame(['off', 'submittingAuthor', 'off'], $contexts->pluck('submission_acknowledgement')->all());
        $this->assertSame('Biology', $contexts[0]->name->in('en'));

        // Once more changes nothing.
        $versions = InstalledVersion::query()->count();
        $migrations = DB::table('migrations')->count();
        $this->upgrade()->assertSuccessful()->doesntExpectOutputToContain('submissions to read');
        $this->assertSame([$versions, $migrations], [InstalledVersion::query()->count(), DB::table('migrations')->count()]);
    }

    /** @return iterable<array{string}> */
    public static function numbers(): iterable
    {
        yield 'like that of the old database' => ['3.6.0'];
        yield 'a new one' => ['4.0.0'];
    }

    #[DataProvider('numbers')]
    public function test_the_number_of_this_version_does_not_matter(string $number): void
    {
        config(['pkp.version' => $number]);

        // The first upgrade was interrupted. Its last steps are still to do.
        app(Baseline::class)->adopt();
        $this->storeOldSetting('physics', 'themePluginPath', 'vanished');
        $this->queue(json_encode(['displayName' => DeleteContextJob::class, 'data' => ['commandName' => DeleteContextJob::class, 'command' => serialize(new DeleteContextJob(new Context))]]));

        $this->upgrade()->assertSuccessful()->expectsOutputToContain('0 submissions to read')->expectsOutputToContain('vanished: physics');
        $this->assertSame("$number.0", InstalledVersion::current()->number());
        $this->assertSame('off', Context::query()->where('path', 'biology')->firstOrFail()->submission_acknowledgement);
        $this->assertSame('0', DB::table('site_settings')->where('setting_name', 'rateLimitEnabled')->value('setting_value'));

        // And they are done only once.
        $this->upgrade()->assertSuccessful()->doesntExpectOutputToContain('submissions to read');
    }

    public function test_it_refuses_while_jobs_of_version_3_are_waiting(): void
    {
        $this->queue('{}');
        $this->queue(json_encode(['displayName' => 'PKP\\jobs\\doi\\DepositSubmission', 'data' => ['commandName' => 'PKP\\jobs\\doi\\DepositSubmission', 'command' => 'O:32:"PKP\\jobs\\doi\\DepositSubmission":0:{}']]), now()->addHour()->timestamp);

        $this->upgrade()->assertFailed()->expectsOutputToContain('2 jobs are waiting in the queue. This version cannot run 2 of them.');
        $this->assertFalse(Schema::hasTable('migrations'));
        $this->assertDatabaseCount('sessions', 1);

        // Cut off when the table was copied.
        $this->queue('{"displayName":');
        $this->upgrade()->assertFailed()->expectsOutputToContain('3 jobs are waiting in the queue. This version cannot run 3 of them.');

        $this->upgrade('--discard-jobs')->assertSuccessful()->expectsOutputToContain('Deleted 3 jobs');
        $this->assertDatabaseEmpty('jobs');
    }

    public function test_the_next_upgrades_do_not_lose_jobs_either(): void
    {
        $this->upgrade()->assertSuccessful();
        $job = json_encode(['displayName' => DeleteContextJob::class, 'data' => ['commandName' => DeleteContextJob::class, 'command' => serialize(new DeleteContextJob(Context::query()->firstOrFail()))]]);

        // The same version again: whatever it can run may wait.
        $this->queue($job);
        $this->upgrade()->assertSuccessful();

        // Between two versions the old one should do what is due.
        InstalledVersion::query()->ofApplication()->where('current', true)->update(['revision' => 99]);
        $this->upgrade()->assertFailed()->expectsOutputToContain('1 jobs are waiting in the queue. This version cannot run 0 of them.');
        $this->assertSame(99, InstalledVersion::current()->revision);
        $this->upgrade('--discard-jobs')->assertSuccessful();
        $this->assertDatabaseCount('jobs', 1);

        // Its class can also be only in what it carries. Then it is of an earlier version, whatever the number says.
        DB::table('jobs')->delete();
        $this->queue(str_replace('Pkp\\\\Core\\\\Models\\\\Context', 'Pkp\\\\Core\\\\Models\\\\Journal', $job));
        $this->upgrade()->assertFailed()->expectsOutputToContain('This version cannot run 1 of them.');
    }

    public function test_settings_are_put_where_they_are_read(): void
    {
        // As if it had languages. Emptied, it came back.
        $this->storeOldSetting('biology', 'contactPhone', 'old', 'fr_CA');
        $this->storeOldSetting('biology', 'contactPhone', '604 555 0100', 'en');
        $this->storeOldSetting('biology', 'contactName', 'Of the past', 'en');
        $this->storeOldSetting('biology', 'contactName', 'Of today');
        // The main language counts, not the first one of the alphabet.
        $this->storeOldSetting('biology', 'mailingAddress', 'Of a language that nobody has', 'aa');
        $this->storeOldSetting('biology', 'mailingAddress', '1 Main Street', 'en');
        // And one that has languages without any.
        $this->storeOldSetting('biology', 'about', '<p>All of life.</p>');
        $this->storeOldSetting('chemistry', 'supportedLocales', 'a:2:{i:0;s:2:"en";i:1;s:5:"fr_CA";}');
        $this->storeOldSetting('chemistry', 'homepageImage', '{"uploadName":"cut o', 'en');
        // What version 3 stored where it had no translation.
        $this->storeOldSetting('physics', 'name', '##default.groups.name.author##', 'fr_CA');
        $this->storeOldSetting('physics', 'acronym', '##no.such.message##', 'fr_CA');
        // Somebody wrote this.
        $this->storeOldSetting('physics', 'about', '## Read physics.example.org ##', 'fr_CA');

        $this->upgrade()->assertSuccessful();

        [$biology, $chemistry, $physics] = Context::query()->orderBy('path')->get()->all();
        $this->assertSame(['604 555 0100', 'Of today'], [$biology->contact_phone, $biology->contact_name]);
        $biology->patch(['contact_phone' => null])->save();
        $this->assertNull($biology->refresh()->contact_phone);
        $this->assertSame(['en' => '<p>All of life.</p>'], $biology->about->all());
        $this->assertSame(['en', 'fr_CA'], $chemistry->supported_locales);
        $this->assertSame([], $chemistry->homepage_image->all());
        $this->assertSame(__('default.groups.name.author', [], 'fr_CA'), $physics->name->in('fr_CA'));
        $this->assertNull($physics->acronym->in('fr_CA'));
        $this->assertSame('## Read physics.example.org ##', $physics->about->in('fr_CA'));
        $this->assertSame('1 Main Street', $biology->mailing_address);
    }

    public function test_it_names_the_plugins_that_nobody_has_tried_with_this_version(): void
    {
        $this->app->instance(PluginManager::class, PluginManager::ofInstallation($this->app, __DIR__.'/../fixtures/newer-plugins'));

        $this->upgrade()->assertSuccessful()->expectsOutputToContain('Their authors do not say')->expectsOutputToContain('of-all 2.0.0');
    }

    public function test_an_old_context_whose_theme_is_gone_gets_the_default_one(): void
    {
        config(['pkp.theme' => 'plain']);
        $this->storeOldSetting('physics', 'themePluginPath', 'vanished');
        $this->storeOldSetting('chemistry', 'themePluginPath', 'default');

        $this->upgrade()->assertSuccessful()
            ->expectsOutputToContain('Readers see the default theme now')->expectsOutputToContain('vanished: physics')->doesntExpectOutputToContain('chemistry');

        $this->assertSame(['default', 'default', 'default'], Context::query()->orderBy('path')->get()->pluck('theme_plugin_path')->all(), 'Also if nobody had chosen one.');
        $this->assertSame('default', Site::current()->theme_plugin_path);

        // A theme that goes away later keeps its place, for it can be installed again.
        Context::query()->where('path', 'physics')->firstOrFail()->update(['theme_plugin_path' => 'later']);
        $this->upgrade()->assertSuccessful();
        $this->assertSame('later', Context::query()->where('path', 'physics')->firstOrFail()->theme_plugin_path);
    }

    /** The name of a plugin has no capitals any more. */
    public function test_a_theme_that_was_ported_is_found_by_its_old_name(): void
    {
        $this->storeOldSetting('physics', 'themePluginPath', 'noVariables');

        $this->upgrade()->assertSuccessful()->doesntExpectOutputToContain('noVariables');

        $this->assertSame('no-variables', Context::query()->where('path', 'physics')->firstOrFail()->theme_plugin_path);
    }

    public function test_it_says_what_is_missing_afterwards(): void
    {
        User::factory()->count(2)->create();
        app(Census::class)->begin(isAnew: true);
        User::query()->orderBy('user_id')->firstOrFail()->delete();

        // From another try, before the backup was restored.
        $this->upgrade()->assertSuccessful()->doesntExpectOutputToContain('users: 1 of 2');

        // An upgrade that was interrupted remembers its beginning.
        User::factory()->create();
        app(Census::class)->begin(isAnew: true);
        User::query()->orderBy('user_id')->firstOrFail()->delete();
        $this->upgrade()->assertSuccessful()->expectsOutputToContain('users: 1 of 2');
        $this->assertFileDoesNotExist(storage_path('app/upgrade.json'));
    }

    public function test_the_cache_must_not_have_the_configuration_of_the_last_version(): void
    {
        $this->app->instance('config_loaded_from_cache', true);

        $this->upgrade()->assertFailed()->expectsOutputToContain('optimize:clear');
        $this->assertFalse(Schema::hasTable('migrations'));
    }

    public function test_it_asks_for_a_backup(): void
    {
        $this->artisan(config('pkp.app').':upgrade')->expectsConfirmation('This changes the database and files. Do you have a backup of both?')->assertFailed()->expectsOutputToContain('Nothing was changed');
        $this->assertFalse(Schema::hasTable('migrations'));
    }

    public function test_it_refuses_other_databases(): void
    {
        DB::table('versions')->update(['product' => 'another']);
        $this->upgrade()->assertFailed()->expectsOutputToContain('This is not the database of');
        $this->assertDatabaseCount('sessions', 1);
        $this->assertFalse(Schema::hasTable('migrations'));

        Schema::drop('versions');
        $this->upgrade()->assertFailed()->expectsOutputToContain(config('pkp.app').':install');
    }

    public function test_the_pages_of_the_static_pages_plugin_become_custom_pages(): void
    {
        Schema::create('static_pages', function (Blueprint $table) {
            $table->bigInteger('static_page_id')->autoIncrement();
            $table->string('path');
            $table->bigInteger('context_id');
        });
        Schema::create('static_page_settings', function (Blueprint $table) {
            $table->bigInteger('static_page_id');
            $table->string('locale', 14)->default('');
            $table->string('setting_name');
            $table->longText('setting_value')->nullable();
            $table->string('setting_type', 6);
        });
        [$physics, $chemistry] = [$this->idOfOld('physics'), $this->idOfOld('chemistry')];
        foreach ([$physics => '1', $chemistry => '0'] as $journal => $enabled) {
            DB::table('plugin_settings')->insert(['plugin_name' => 'staticpagesplugin', 'context_id' => $journal, 'setting_name' => 'enabled', 'setting_value' => $enabled, 'setting_type' => 'bool']);
        }
        foreach ([[$physics, 'fees', 'Fees'], [$physics, 'taken', 'Second'], [$chemistry, 'fees', 'Hidden']] as $index => [$journal, $path, $title]) {
            DB::table('static_pages')->insert(['static_page_id' => $index + 1, 'context_id' => $journal, 'path' => $path]);
            foreach (['title' => $title, 'content' => "<p>$title</p>"] as $name => $value) {
                DB::table('static_page_settings')->insert(['static_page_id' => $index + 1, 'locale' => 'en', 'setting_name' => $name, 'setting_value' => $value, 'setting_type' => 'string']);
            }
        }
        DB::table('navigation_menu_items')->insert(['context_id' => $physics, 'type' => 'NMI_TYPE_CUSTOM', 'path' => 'taken']);

        $this->upgrade()->assertSuccessful();

        $page = CustomPage::at('fees', Context::findOrFail($physics));
        $this->assertSame(['Fees', '<p>Fees</p>'], [$page?->title, $page?->content]);
        $this->assertNull(CustomPage::at('fees', Context::findOrFail($chemistry)));
        $this->assertSame(1, DB::table('navigation_menu_items')->where('context_id', $physics)->where('path', 'taken')->count());
    }

    private function upgrade(string $options = ''): PendingCommand
    {
        return $this->artisan(config('pkp.app').":upgrade --force $options");
    }

    private function queue(string $payload, int $availableAt = 1): void
    {
        DB::table('jobs')->insert(['queue' => 'queue', 'payload' => $payload, 'attempts' => 0, 'available_at' => $availableAt, 'created_at' => 1]);
    }
}
