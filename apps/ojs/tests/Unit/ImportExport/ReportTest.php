<?php

namespace Tests\Unit\ImportExport;

use PHPUnit\Framework\TestCase;
use Pkp\Core\ImportExport\Report;

final class ReportTest extends TestCase
{
    public function test_the_same_message_about_the_same_thing_is_there_once(): void
    {
        $report = new Report;
        $report->warning('No date.', 'Article "A"');
        $report->warning('No date.', 'Article "A"');
        $report->warning('No date.', 'Article "B"');

        $this->assertSame(2, $report->counts()['warning']);
        $this->assertSame(['Article "A"', 'Article "B"'], array_column($report->messages(), 'place'));
    }

    public function test_what_was_not_done_after_all_is_forgotten(): void
    {
        $report = new Report;
        $report->warning('No date.');
        $report->warnIfDone('It was created.', 'Article "A"');
        $report->warnIfDone('It was created.', 'Article "A"');
        $report->item('Articles', 'A');
        $report->forgetItems();

        $this->assertSame([['No date.'], ['error' => 0, 'warning' => 1], []], [array_column($report->messages(), 'text'), $report->counts(), $report->items()]);
    }

    public function test_errors_are_kept_when_there_are_too_many_messages(): void
    {
        $report = new Report;

        for ($i = 0; $i < 600; $i++) {
            $report->warning("Warning $i");
        }

        $report->error('An error');

        $this->assertSame(['error' => 1, 'warning' => 600], $report->counts());
        $this->assertCount(500, $report->messages());
        $this->assertContains('An error', array_column($report->messages(), 'text'));
    }
}
