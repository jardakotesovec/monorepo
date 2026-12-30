<?php

namespace Pkp\Core\Tests;

use Illuminate\Support\Facades\Exceptions;
use Pkp\Core\Actions\Contexts\CreateContext;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;
use Throwable;

/** With the plugin Clumsy, which fails in the head, in slots and in blocks, and of which nobody can make a block and a tool. */
final class OptionalPartsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $context = app(CreateContext::class)->handle([
            'path' => 'moss', 'name' => ['en' => 'Moss'], 'acronym' => ['en' => 'M'], 'contact_name' => 'Office', 'contact_email' => 'office@example.org',
        ], null);
        $context->update(['sidebar' => ['clumsy-data', 'clumsy-no-view', 'clumsy-view', 'clumsy-made', 'developedbyblockplugin']]);
        $this->enablePlugin('clumsy', $context);
    }

    protected function examplePlugins(): array
    {
        return [__DIR__.'/fixtures/clumsy'];
    }

    public function test_a_plugin_that_throws_leaves_the_page_standing(): void
    {
        // Not production: there the hosts are checked, and that would last for the tests that follow.
        $this->app['env'] = 'local';
        $exceptions = Exceptions::fake();

        $page = $this->get('/moss')->assertOk()->assertDontSee('Half a sentence');

        // The parts after those that failed are there, up to the end.
        $page->assertSeeInOrder(['<title>', 'Well done', '<body', 'https://pkp.sfu.ca', '</body>', '</html>'], false);
        $this->assertEqualsCanonicalizing(
            ['in the head', 'in the data of a slot', 'in the view of a slot', 'in the data of a block', 'in the name of a view', 'in the view of a block', 'while a block is made'],
            array_map(fn (Throwable $exception) => preg_replace('/ \(View: .*/', '', $exception->getMessage()), $exceptions->reported()),
        );
    }

    public function test_a_tool_that_nobody_can_make_leaves_the_others_in_the_list(): void
    {
        $this->app['env'] = 'local';
        $exceptions = Exceptions::fake();
        $context = Context::query()->sole();

        $tools = $this->actingAs($this->userWithRole(Role::Manager, $context))->getJson($this->apiOf($context, 'tools'))->assertOk()->json('data.*.name');

        $this->assertNotSame([], $tools);
        $this->assertNotContains('clumsy', $tools);
        $this->assertContains('while a tool is made', array_map(fn (Throwable $exception) => $exception->getMessage(), $exceptions->reported()));
    }

    public function test_tests_see_the_error(): void
    {
        $this->withoutExceptionHandling()->expectExceptionMessage('while a block is made');

        $this->get('/moss');
    }
}
