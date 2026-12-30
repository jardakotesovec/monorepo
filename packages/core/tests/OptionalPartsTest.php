<?php

namespace Pkp\Core\Tests;

use Illuminate\Support\Facades\Exceptions;
use Pkp\Core\Actions\Contexts\CreateContext;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ToolRun;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;
use Throwable;

/** With the plugin Clumsy, which fails in the head, in slots and in blocks, and of which nobody can make a block and a tool. Its other tools cannot be described. */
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

    public function test_a_tool_that_fails_leaves_the_others_in_the_list(): void
    {
        $this->app['env'] = 'local';
        $exceptions = Exceptions::fake();
        $context = Context::query()->sole();

        $tools = $this->actingAs($this->userWithRole(Role::Manager, $context))->getJson($this->apiOf($context, 'tools'))->assertOk()->json('data.*.name');

        $this->assertNotSame([], $tools);
        $this->assertSame([], array_intersect(['clumsy', 'clumsy-title', 'clumsy-operations'], $tools));
        $this->assertEqualsCanonicalizing(
            ['while a tool is made', 'in the title of a tool', 'in the operations of a tool'],
            array_unique(array_map(fn (Throwable $exception) => $exception->getMessage(), $exceptions->reported())),
        );
        // The page of another one does not ask them.
        $this->getJson($this->apiOf($context, "tools/$tools[0]"))->assertOk();
    }

    /** Whoever may not use a tool any more does not find what they did with it, whether or not it works. */
    public function test_runs_of_a_tool_that_fails_are_only_for_those_who_can_use_it(): void
    {
        $this->app['env'] = 'local';
        Exceptions::fake();
        $context = Context::query()->sole();

        foreach ([[false, 0], [true, 1]] as [$canManageUsers, $runs]) {
            $manager = $this->userWithRole(Role::Manager, $context, ['permit_settings' => $canManageUsers]);
            $run = ToolRun::factory()->create(['context_id' => $context->id, 'user_id' => $manager->id, 'tool' => 'clumsy-title']);

            $this->actingAs($manager)->getJson($this->apiOf($context, 'toolRuns'))->assertOk()->assertJsonCount($runs, 'data');
            $this->getJson($this->apiOf($context, "toolRuns/$run->id"))->assertStatus($canManageUsers ? 200 : 403);
        }
    }

    public function test_tests_see_the_error(): void
    {
        $this->withoutExceptionHandling()->expectExceptionMessage('while a block is made');

        $this->get('/moss');
    }
}
