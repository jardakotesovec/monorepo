<?php

namespace DefaultTheme\Tests;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Pkp\Core\Fields\Field;
use Pkp\Core\Fields\FieldDescription;
use Pkp\Core\Models\Context;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;
use Pkp\Core\Website\Themes;

final class OptionsTest extends TestCase
{
    use RefreshDatabase;

    private Context $context;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSite();
        $this->context = Context::factory()->create(['theme_plugin_path' => 'default']);
    }

    #[TestWith(['true', true])]
    #[TestWith(['1', true])]
    #[TestWith(['false', false])]
    #[TestWith(['', false])]
    public function test_what_version_3_has_stored_is_understood(string $stored, bool $value): void
    {
        $this->store('useHomepageImageAsHeader', $stored);
        $this->store('typography', 'lora');
        $this->store('baseColour', '#003B6F');

        $theme = app(Themes::class)->of($this->context);

        $this->assertSame($value, $theme->option('use_homepage_image_as_header'));
        $this->assertSame('lora', $theme->option('typography'));
        $this->assertStringContainsString('--font:Lora, serif;', (string) $theme->cssVariables());
        $this->assertStringContainsString('--base-colour:#003B6F;', (string) $theme->cssVariables());
    }

    #[TestWith(['["1","3"]'])]
    #[TestWith(['"[\"1\",\"3\"]"'])]
    public function test_a_list_can_be_encoded_twice(string $stored): void
    {
        $this->assertSame(['1', '3'], Field::list('content')->fromStorage($stored));
    }

    /** The boxes of the settings compare them with what is stored. */
    public function test_values_that_look_like_numbers_are_offered_as_text(): void
    {
        $options = FieldDescription::of(Field::list('content')->options(['1' => 'One', '3' => 'Three']), [])['options'];

        $this->assertSame(['1', '3'], array_column($options, 'value'));
    }

    #[TestWith(['url(#)'])]
    #[TestWith(['#fff;}</style><script>alert(1)</script>'])]
    #[TestWith(["#003B6F\n;background:url(https://example.org)"])]
    public function test_something_else_than_a_colour_gives_the_usual_one(string $stored): void
    {
        $this->store('baseColour', $stored);

        $this->assertStringContainsString('--base-colour:#1E6292;', $variables = (string) app(Themes::class)->of($this->context)->cssVariables());
        $this->assertStringNotContainsString($stored, $variables);
    }

    private function store(string $name, string $value): void
    {
        DB::table('plugin_settings')->insert(['plugin_name' => 'defaultthemeplugin', 'context_id' => $this->context->id, 'setting_name' => $name, 'setting_value' => $value]);
        cache()->flush();
    }
}
