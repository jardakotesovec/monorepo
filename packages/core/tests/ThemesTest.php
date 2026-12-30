<?php

namespace Pkp\Core\Tests;

use PHPUnit\Framework\Attributes\TestWith;
use Pkp\Core\Models\Context;
use Pkp\Core\Plugins\Manifest;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;
use Pkp\Core\Website\Themes;

/** The usual theme of an application, `pkp.theme`. */
final class ThemesTest extends TestCase
{
    use RefreshDatabase;

    protected function examplePlugins(): array
    {
        return [__DIR__.'/fixtures/themes'];
    }

    public function test_a_new_context_has_the_usual_theme(): void
    {
        config(['pkp.theme' => 'plain']);

        $this->assertSame('plain', (new Context)->theme_plugin_path);
        $this->assertSame(['plain', 'default'], $this->names(app(Themes::class)->chosen(new Context)));
    }

    public function test_it_takes_the_place_of_a_theme_that_is_not_installed(): void
    {
        config(['pkp.theme' => 'plain']);

        $this->assertSame(['plain', 'default'], $this->names(app(Themes::class)->chosen(new Context(['theme_plugin_path' => 'gone']))));
    }

    public function test_it_has_to_be_installed(): void
    {
        config(['pkp.theme' => 'gone']);

        $this->expectExceptionMessage('The theme gone, which the configuration names, is missing or broken.');
        app(Themes::class)->chosen(new Context);
    }

    public function test_a_theme_whose_options_throw_leaves_the_website_to_the_usual_one(): void
    {
        $this->createSite();
        config(['pkp.theme' => 'plain']);

        $theme = app(Themes::class)->of(new Context(['theme_plugin_path' => 'no-options']));

        $this->assertSame('plain', $theme->manifest->name);
        $this->assertSame(['no-options' => 'The options are broken.'], app(PluginManager::class)->failures());
    }

    public function test_a_theme_whose_variables_throw_has_those_of_its_parents(): void
    {
        $this->createSite();
        config(['pkp.theme' => 'plain']);
        $themes = app(Themes::class);

        $this->assertEquals(
            $themes->of(new Context)->cssVariables(['--more' => 'red']),
            $themes->of(new Context(['theme_plugin_path' => 'no-variables']))->cssVariables(['--more' => 'red']),
        );
    }

    #[TestWith(['red;} body{display:none'])]
    #[TestWith(['</style><script>alert(1)</script>'])]
    public function test_no_variable_ends_the_rule_or_the_element(string $value): void
    {
        $this->createSite();
        config(['pkp.theme' => 'plain']);
        $theme = app(Themes::class)->of(new Context);

        $this->assertEquals($theme->cssVariables(), $theme->cssVariables(['--more' => $value]));
    }

    /**
     * @param  list<Manifest>  $themes
     * @return list<string>
     */
    private function names(array $themes): array
    {
        return array_column($themes, 'name');
    }
}
