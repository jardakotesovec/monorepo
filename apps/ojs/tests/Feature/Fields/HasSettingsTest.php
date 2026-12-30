<?php

namespace Tests\Feature\Fields;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;
use Pkp\Core\Enums\CategoryOrder;
use Pkp\Core\Fields\Field;
use Pkp\Core\Fields\FieldRegistry;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\User;
use Pkp\Core\Support\Localized;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class HasSettingsTest extends TestCase
{
    use RefreshDatabase;

    private int $journalId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->journalId = DB::table('journals')->insertGetId(['path' => 'j', 'primary_locale' => 'en'], 'journal_id');
    }

    private function category(array $attributes = []): Category
    {
        return Category::create(['context_id' => $this->journalId, 'path' => 'physics', ...$attributes]);
    }

    private function rows(Category $category): array
    {
        return DB::table('category_settings')->where('category_id', $category->id)
            ->orderBy('setting_name')->orderBy('locale')
            ->get()->map(fn ($r) => [$r->setting_name, $r->locale, $r->setting_value])->all();
    }

    public function test_fields_are_stored_as_camel_case_rows_and_read_back(): void
    {
        $category = $this->category(['title' => ['en' => 'Physics', 'fr_CA' => 'Physique'], 'sort_option' => CategoryOrder::TitleAsc]);

        $this->assertSame([
            ['sortOption', '', 'title-ASC'],
            ['title', 'en', 'Physics'],
            ['title', 'fr_CA', 'Physique'],
        ], $this->rows($category));

        $found = Category::findOrFail($category->id);
        $this->assertSame('Physique', $found->title->in('fr_CA'));
        $this->assertSame(CategoryOrder::TitleAsc, $found->sort_option);
    }

    public function test_localized_value_prints_in_the_current_locale_and_falls_back(): void
    {
        $title = new Localized(['de' => 'Physik', 'fr_CA' => 'Physique']);

        $this->app->setLocale('fr_CA');
        $this->assertSame('Physique', (string) $title);
        $this->app->setLocale('en');
        $this->assertSame('Physik', (string) $title);
        $this->assertSame('de', $title->bestLocale());
    }

    public function test_saving_writes_only_what_changed_and_removes_dropped_locales(): void
    {
        $category = $this->category(['title' => ['en' => 'Physics', 'fr_CA' => 'Physique']]);
        $category = Category::findOrFail($category->id);

        $category->title = $category->title->with(['en' => 'Applied physics', 'fr_CA' => null]);
        $this->assertTrue($category->isDirty('title'));
        $category->save();

        $this->assertSame([['title', 'en', 'Applied physics']], $this->rows($category));
        $this->assertTrue($category->wasChanged('title'));
        $this->assertFalse($category->isDirty());

        DB::enableQueryLog();
        $category->title = ['en' => 'Applied physics'];
        $category->save();
        $this->assertSame([], DB::getQueryLog());
    }

    public function test_setting_a_field_back_to_its_original_value_is_not_a_change(): void
    {
        $category = $this->category(['sort_option' => CategoryOrder::TitleAsc]);
        $category->sort_option = CategoryOrder::TitleDesc;
        $category->sort_option = CategoryOrder::TitleAsc;

        $this->assertFalse($category->isDirty());
    }

    public function test_a_list_loads_its_fields_in_one_query(): void
    {
        foreach (range(1, 5) as $i) {
            $this->category(['path' => "c$i", 'title' => ['en' => "C$i"]]);
        }

        DB::enableQueryLog();
        $titles = Category::orderBy('category_id')->get()->map(fn ($c) => (string) $c->title)->all();

        $this->assertSame(['C1', 'C2', 'C3', 'C4', 'C5'], $titles);
        $this->assertCount(2, DB::getQueryLog());
    }

    public function test_a_plugin_field_works_like_a_core_field(): void
    {
        $this->app->make(FieldRegistry::class)->add(Category::class, Field::boolean('featured')->default(false));

        $category = $this->category();
        $this->assertFalse($category->getAttribute('featured'));

        $category->update(['featured' => true]);
        $this->assertTrue(Category::whereField('featured', true)->sole()->getAttribute('featured'));
    }

    public function test_a_field_name_can_only_be_defined_once(): void
    {
        $this->expectException(LogicException::class);
        $this->app->make(FieldRegistry::class)->add(Category::class, Field::string('title'));
    }

    public function test_rows_without_a_definition_survive_a_save(): void
    {
        $category = $this->category(['title' => ['en' => 'Physics']]);
        DB::table('category_settings')->insert(['category_id' => $category->id, 'locale' => '', 'setting_name' => 'disabledPlugin', 'setting_value' => 'x']);

        Category::findOrFail($category->id)->update(['title' => ['en' => 'Changed']]);

        $this->assertContains(['disabledPlugin', '', 'x'], $this->rows($category));
    }

    public function test_replicate_copies_the_fields(): void
    {
        $copy = $this->category(['title' => ['en' => 'Physics']])->replicate();
        $copy->path = 'copy';
        $copy->save();

        $this->assertSame([['title', 'en', 'Physics']], $this->rows($copy));
    }

    public function test_refresh_drops_unsaved_values(): void
    {
        $category = $this->category(['title' => ['en' => 'Physics']]);
        $category->title = ['en' => 'Unsaved'];

        $this->assertSame('Physics', (string) $category->refresh()->title);
    }

    public function test_a_localized_field_rejects_a_plain_string(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->category(['title' => 'Physics']);
    }

    public function test_a_change_of_a_column_alone_is_saved(): void
    {
        $user = User::factory()->create();
        $user->disabled = true;

        $this->assertTrue($user->isDirty());
        $this->assertTrue($user->isDirty('disabled'));
        $this->assertFalse($user->isDirty('given_name'));

        $user->save();

        $this->assertTrue($user->wasChanged());
        $this->assertFalse($user->isDirty());
        $this->assertTrue($user->fresh()->disabled);
    }

    public function test_an_unchanged_model_is_not_dirty(): void
    {
        $user = User::factory()->create()->fresh();

        $this->assertFalse($user->isDirty());
        $user->save();
        $this->assertFalse($user->wasChanged());
    }
}
