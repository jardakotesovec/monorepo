<?php

namespace Tests\Feature\Reports;

use Illuminate\Support\Facades\Exceptions;
use Illuminate\Testing\TestResponse;
use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Enums\Role;
use Pkp\Core\Extensions\Contracts\Report;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Institution;
use Pkp\Core\Models\SubmissionCounterMetric;
use Pkp\Core\Models\User;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Reports\DateRange;
use Pkp\Core\Reports\ReportRequest;
use RuntimeException;

final class ReportApiTest extends ReportTestCase
{
    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-10 12:00');
        $this->manager = $this->userWithRole(Role::Manager, $this->journal);
    }

    public function test_the_list_has_what_the_page_needs(): void
    {
        app(Extensions::class)->add(Report::class, StationeryReport::class);
        $reports = collect($this->actingAs($this->manager)->getJson(self::URL)->assertOk()->json('data'))->keyBy('name');

        $this->assertSame(['articles', 'counter', 'reviews', 'stationery', 'subscriptions', 'users'], $reports->keys()->sort()->values()->all());
        $this->assertSame('Articles Report', $reports['articles']['title']);
        $this->assertSame(['startDate', 'endDate', 'withPrices', 'colours'], array_column($reports['stationery']['options'], 'name'));
        $this->assertSame(['startDate' => null, 'endDate' => null, 'withPrices' => true, 'colours' => null], $reports['stationery']['values']);
        $this->assertSame('http://localhost'.self::URL.'/stationery', $reports['stationery']['url']);
    }

    public function test_who_gets_which(): void
    {
        $names = fn (Role $role) => array_column($this->visitJson($this->userWithRole($role, $this->journal))->assertOk()->json('data'), 'name');

        $this->assertEqualsCanonicalizing(['articles', 'counter', 'reviews'], $names(Role::SectionEditor));
        $this->assertSame(['subscriptions'], $names(Role::SubscriptionManager));

        // Only managers may have the reports for libraries while the journal keeps them.
        $this->journal->forceFill(['is_sushi_api_public' => false])->save();
        $this->assertEqualsCanonicalizing(['articles', 'reviews'], $names(Role::SectionEditor));
        $this->visit(self::URL.'/counter', $this->userWithRole(Role::SectionEditor, $this->journal))->assertForbidden();
        $this->assertContains('counter', $names(Role::Manager));
        $this->visit(self::URL.'/articles', $this->userWithRole(Role::SubscriptionManager, $this->journal))->assertForbidden();
        $this->visit(self::URL.'/subscriptions', $this->userWithRole(Role::SectionEditor, $this->journal))->assertForbidden();

        foreach ([Role::Assistant, Role::Author, Role::Reviewer, Role::Reader] as $role) {
            $user = $this->userWithRole($role, $this->journal);
            $this->visitJson($user)->assertForbidden();
            $this->visit(self::URL.'/articles', $user)->assertForbidden();
        }

        $this->visit(self::URL.'/articles', $this->userWithRole(Role::Manager, Journal::factory()->create()))->assertForbidden();
        $this->visit(self::URL.'/nothing', $this->manager)->assertNotFound();
    }

    public function test_the_people_of_the_journal(): void
    {
        $author = $this->userWithRole(Role::Author, $this->journal);
        $author->forceFill(['email' => 'ana@example.org', 'country' => 'BR'])->save();
        $this->userWithRole(Role::Reader, $this->journal);
        $this->userWithRole(Role::Author, Journal::factory()->create());
        $group = $author->memberships()->sole()->user_group_id;

        $file = $this->visit(self::URL."/users?userGroupIds[]=$group", $this->manager)->assertOk()->streamedContent();
        $lines = explode("\n", trim($file));

        $this->assertCount(2, $lines);
        $this->assertStringContainsString('ana@example.org', $lines[1]);
        $this->assertStringContainsString('Brazil', $lines[1]);
        $this->visit(self::URL.'/users', $this->userWithRole(Role::SectionEditor, $this->journal))->assertForbidden();
    }

    public function test_a_plugin_that_is_off_has_no_report(): void
    {
        app(PluginManager::class)->settings('articles-report', $this->journal)->setEnabled(false);

        $this->visit(self::URL.'/articles', $this->manager)->assertNotFound();
        $this->assertNotContains('articles', array_column($this->visitJson($this->manager)->json('data'), 'name'));

        // The same for all that an address names.
        app(PluginManager::class)->settings('native', $this->journal)->setEnabled(false);
        $this->visit('/api/v2/journals/physics/tools/native', $this->manager)->assertNotFound();
    }

    public function test_the_options_come_with_their_types_and_formulas_do_no_harm(): void
    {
        app(Extensions::class)->add(Report::class, StationeryReport::class);

        $this->assertSame([
            ['Pen', 'yes', '2026-02-01 00:00:00', "'=1+1", "'+420 123", '-5', 'a"b\\"c'],
            ['colours: blue, red'],
        ], $this->report('stationery', $this->manager, '?startDate=2026-02-01&colours[]=blue&colours[]=red'));
        $this->assertSame('no', $this->report('stationery', $this->manager, '?withPrices=0')[0][1]);
        $this->get(self::URL.'/stationery')->assertHeader('Content-Disposition', 'attachment; filename=stationery-physics-20260310.csv');

        foreach (['startDate=yesterday', 'colours[]=green', 'withPrices=maybe'] as $query) {
            $this->actingAs($this->manager)->getJson(self::URL."/stationery?$query")->assertUnprocessable();
        }
    }

    public function test_an_error_is_not_a_file_and_a_part_says_that_it_is_one(): void
    {
        Exceptions::fake();
        app(Extensions::class)->add(Report::class, StationeryReport::class);

        $this->visit(self::URL.'/stationery?startDate=1999-01-01', $this->manager)->assertServerError();
        $lines = $this->report('stationery', $this->manager, '?startDate=2000-01-01');
        $this->assertCount(2, $lines);
        $this->assertSame([__('manager.statistics.reports.incomplete')], $lines[1]);
        Exceptions::assertReported(fn (RuntimeException $exception) => $exception->getMessage() === 'In the middle.');
    }

    public function test_counter_for_everybody_and_for_an_institution(): void
    {
        $article = $this->article(['title' => ['en' => 'On salt'], 'date_published' => '2025-06-01']);
        $library = Institution::factory()->for($this->journal)->create(['name' => ['en' => 'Library']]);
        SubmissionCounterMetric::factory()->create([
            'submission_id' => $article->submission_id, 'context_id' => $this->journal->id, 'month' => 202601,
            'metric_investigations' => 5, 'metric_investigations_unique' => 4, 'metric_requests' => 3, 'metric_requests_unique' => 2,
        ]);

        $lines = $this->report('counter', $this->manager, '?report=ir_a1');
        $this->assertContains(['Report_ID', 'IR_A1'], $lines);
        $this->assertContains(['Institution_Name', 'The World'], $lines);
        $this->assertStringContainsString('On salt', json_encode($lines));
        $this->assertContains(['Reporting_Period', 'Begin_Date=2025-07-01;End_Date=2026-02-28'], $lines);

        $lines = $this->report('counter', $this->manager, "?report=ir_a1&institution=$library->id");
        $this->assertContains(['Institution_Name', 'Library'], $lines);
        $this->assertStringNotContainsString('On salt', json_encode($lines));

        $this->actingAs($this->manager)->getJson(self::URL.'/counter?startDate=2026-02-01&endDate=2025-01-01')->assertUnprocessable()->assertJsonValidationErrors('endDate');
        $this->getJson(self::URL.'/counter?institution='.Institution::factory()->create()->id)->assertUnprocessable();
    }

    private function visitJson(User $user): TestResponse
    {
        return $this->visit(self::URL, $user);
    }
}

/** What a plugin would bring. */
final class StationeryReport implements Report
{
    public function name(): string
    {
        return 'stationery';
    }

    public function title(): string
    {
        return 'Stationery';
    }

    public function description(): string
    {
        return 'Pens.';
    }

    public function permission(): ContextPermission
    {
        return ContextPermission::ManageSettings;
    }

    public function options(Journal $journal, User $user): array
    {
        return [
            ...DateRange::options(),
            Field::boolean('with_prices')->default(true),
            Field::list('colours')->options(['blue' => 'Blue', 'red' => 'Red']),
        ];
    }

    public function rows(ReportRequest $request): iterable
    {
        if ($request->option('start_date')?->year === 1999) {
            throw new RuntimeException('At the beginning.');
        }

        yield ['Pen', $request->option('with_prices') ? 'yes' : 'no', $request->option('start_date'), '=1+1', '+420 123', -5, 'a"b\\"c'];

        if ($request->option('start_date')?->year === 2000) {
            throw new RuntimeException('In the middle.');
        }

        if ($request->option('colours')) {
            yield ['colours: '.implode(', ', $request->option('colours'))];
        }
    }
}
