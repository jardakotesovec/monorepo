<?php

namespace Tests\Feature\Site;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Models\Context as Journal;
use Tests\TestCase;

final class HiddenUsageStatisticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_journals_that_showed_no_chart_go_on_without_the_numbers(): void
    {
        [$without, $withChart, $chosen, $otherTheme] = Journal::factory()->count(4)->create()->modelKeys();

        foreach ([$without => 'default', $withChart => 'default', $chosen => 'default', $otherTheme => 'eidos'] as $id => $theme) {
            DB::table('journal_settings')->where(['journal_id' => $id, 'setting_name' => 'themePluginPath'])->delete();
            DB::table('journal_settings')->insert(['journal_id' => $id, 'locale' => '', 'setting_name' => 'themePluginPath', 'setting_value' => $theme]);
        }

        $this->store('defaultthemeplugin', $without, 'displayStats', 'none');
        $this->store('defaultthemeplugin', $withChart, 'displayStats', 'bar');
        $this->store('eidostheme', $chosen, 'usageStatistics', 'show');

        $migration = require database_path('migrations/2026_02_07_000101_keep_usage_statistics_hidden.php');
        $migration->up();
        $migration->up();

        $this->assertEquals([$without => 'none', $chosen => 'show'], DB::table('plugin_settings')
            ->where(['plugin_name' => 'eidostheme', 'setting_name' => 'usageStatistics'])->pluck('setting_value', 'context_id')->all());
    }

    private function store(string $plugin, int $journal, string $name, string $value): void
    {
        DB::table('plugin_settings')->insert([
            'plugin_name' => $plugin, 'context_id' => $journal, 'setting_name' => $name, 'setting_value' => $value,
        ]);
    }
}
