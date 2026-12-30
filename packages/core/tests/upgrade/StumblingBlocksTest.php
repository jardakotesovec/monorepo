<?php

namespace Pkp\Core\Tests\Upgrade;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\Role;
use Pkp\Core\Testing\BeginsWithVersion3;
use Pkp\Core\Testing\TestCase;
use Pkp\Core\Upgrade\StumblingBlocks;

final class StumblingBlocksTest extends TestCase
{
    use BeginsWithVersion3;

    public function test_submissions_get_a_day_and_a_language(): void
    {
        $context = $this->idOfOld('biology');
        $changed = ['context_id' => $context, 'locale' => 'fr_CA', 'date_last_activity' => '2015-01-05 10:00:00'];
        $forgotten = ['context_id' => $context, 'locale' => null, 'date_last_activity' => null];
        [$changed, $forgotten] = array_map(fn (array $row) => DB::table('submissions')->insertGetId($row, 'submission_id'), [$changed, $forgotten]);
        DB::table('publications')->insert([['submission_id' => $changed, 'last_modified' => null], ['submission_id' => $forgotten, 'last_modified' => null]]);

        app(StumblingBlocks::class)->remove();

        $rows = DB::table('submissions')->orderBy('submission_id')->get();
        $this->assertSame(['fr_CA', 'en'], $rows->pluck('locale')->all());
        $this->assertSame('2015-01-05 10:00:00', $rows[0]->date_submitted);
        $this->assertStringStartsWith(now()->format('Y-m-d'), $rows[1]->date_submitted);
        $this->assertSame($rows->pluck('date_submitted')->all(), DB::table('publications')->orderBy('submission_id')->pluck('last_modified')->all());
    }

    public function test_contexts_get_the_lists_of_their_languages(): void
    {
        $this->storeOldSetting('biology', 'supportedFormLocales', '["fr_CA"]');
        $this->storeOldSetting('biology', 'supportedSubmissionLocales', 'a:1:{i:0;s:5:"fr_CA";}');

        app(StumblingBlocks::class)->remove();

        $this->assertSame(['["fr_CA"]', '["fr_CA"]'], $this->languagesOf('biology'));
        $this->assertSame(['["en"]', '["en"]'], $this->languagesOf('physics'));
    }

    public function test_keys_from_before_32_get_their_names(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('In MySQL and MariaDB a unique key is an index.');
        }

        $old = collect(Schema::getIndexes('users'))->first(fn (array $index) => $index['unique'] && $index['columns'] === ['email']);
        $old && DB::statement("drop index $old[name]");
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('email'));
        Schema::table('users', fn (Blueprint $table) => $table->string('email')->default(''));
        DB::statement('create unique index users_email on users (email)');

        app(StumblingBlocks::class)->remove();
        app(StumblingBlocks::class)->remove();

        $this->assertTrue(DB::table('pg_constraint')->where('conname', 'users_email')->exists());
    }

    public function test_days_that_never_were_are_taken_away(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $this->markTestSkipped('PostgreSQL has never stored such a day.');
        }

        $context = $this->idOfOld('biology');
        DB::statement("set session sql_mode = ''");
        $submission = DB::table('submissions')->insertGetId(['context_id' => $context, 'locale' => 'en', 'date_submitted' => '2015-01-05'], 'submission_id');
        DB::table('publications')->insert([
            ['submission_id' => $submission, 'date_published' => '0000-00-00', 'last_modified' => '2015-01-05 10:00:00'],
            ['submission_id' => $submission, 'date_published' => '2015-00-00', 'last_modified' => '2015-01-05 10:00:00'],
            ['submission_id' => $submission, 'date_published' => '2015-06-07', 'last_modified' => '2015-01-05 10:00:00'],
        ]);
        DB::table('users')->insert(['username' => 'old', 'password' => 'x', 'email' => 'old@example.org', 'date_registered' => '0000-00-00 00:00:00']);

        app(StumblingBlocks::class)->remove();

        $this->assertSame([null, '2015-01-01', '2015-06-07'], DB::table('publications')->orderBy('publication_id')->pluck('date_published')->all());
        $this->assertSame('1970-01-02 00:00:00', DB::table('users')->value('date_registered'));
    }

    public function test_whoever_is_an_author_has_the_role_of_one(): void
    {
        Schema::table('authors', fn (Blueprint $table) => $table->bigInteger('user_group_id')->nullable());
        [$biology, $physics] = [$this->idOfOld('biology'), $this->idOfOld('physics')];
        [$editor, $author, $translator, $elsewhere] = array_map(
            fn (array $group) => DB::table('user_groups')->insertGetId(array_combine(['context_id', 'role_id'], $group), 'user_group_id'),
            [[$biology, Role::Manager->value], [$biology, Role::Author->value], [$biology, Role::Author->value], [$physics, Role::Author->value]],
        );
        $submission = DB::table('submissions')->insertGetId(['context_id' => $biology, 'locale' => 'en'], 'submission_id');
        $publication = DB::table('publications')->insertGetId(['submission_id' => $submission], 'publication_id');
        DB::table('authors')->insert(array_map(
            fn (int $group) => ['email' => 'a@example.org', 'publication_id' => $publication, 'user_group_id' => $group],
            [$editor, $translator, $elsewhere],
        ));

        app(StumblingBlocks::class)->remove();

        $this->assertSame([$author, $translator, $author], DB::table('authors')->orderBy('author_id')->pluck('user_group_id')->all());
    }

    public function test_tables_can_have_foreign_keys(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $this->markTestSkipped('In PostgreSQL all of them can.');
        }

        DB::statement('create table old_guests (name varchar(20)) engine=MyISAM row_format=fixed');

        app(StumblingBlocks::class)->remove();

        $this->assertSame('InnoDB', collect(Schema::getTables(Schema::getCurrentSchemaName()))->firstWhere('name', 'old_guests')['engine']);
    }

    /** @return list<string> in the order of their names */
    private function languagesOf(string $path): array
    {
        $context = ApplicationDefinition::current()->context();

        return DB::table(Str::singular($context->table).'_settings')->where($context->key, $this->idOfOld($path))
            ->whereIn('setting_name', ['supportedFormLocales', 'supportedSubmissionLocales'])->orderBy('setting_name')->pluck('setting_value')->all();
    }
}
