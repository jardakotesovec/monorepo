<?php

namespace Tests\Feature;

use App\Models\Market;
use App\Models\Representative;
use App\Models\SalesRights;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Sales rights and markets as version 3 has written them. */
final class TerritoriesMigrationTest extends TestCase
{
    public function test_an_upgrade_makes_them_readable(): void
    {
        $format = $this->addFormat('PDF');
        $agent = Representative::create(['submission_id' => $this->submission->id, 'role' => '08', 'name' => 'Agents of Vancouver', 'is_supplier' => false]);
        $market = ['publication_format_id' => $format->id, 'market_date_role' => '01', 'market_date_format' => '00', 'market_date' => '20260210'];
        DB::table('markets')->insert([
            [...$market, 'countries_included' => serialize(['CA', 'US']), 'countries_excluded' => serialize(['']), 'regions_included' => null, 'regions_excluded' => serialize(['CA-QC']), 'agent_id' => $agent->id, 'supplier_id' => 0],
            [...$market, 'countries_included' => 'a:1:{i:0;s:2:"C', 'countries_excluded' => '', 'regions_included' => serialize([]), 'regions_excluded' => serialize([]), 'agent_id' => 99999, 'supplier_id' => null],
        ]);
        DB::table('sales_rights')->insert(['publication_format_id' => $format->id, 'type' => '01', 'countries_included' => serialize([2 => 'CA'])]);

        // The second time nothing is left to do.
        foreach ([1, 2] as $time) {
            (require database_path('migrations/2026_02_17_000101_write_territories_as_json.php'))->up();
            [$first, $broken] = Market::query()->orderBy('market_id')->get();

            $this->assertSame([['CA', 'US'], [], [], ['CA-QC']], array_values($first->only(Market::TERRITORY)), "run $time");
            $this->assertSame([$agent->id, null], [$first->agent_id, $first->supplier_id]);
            $this->assertSame([[], [], [], []], array_values($broken->only(Market::TERRITORY)));
            $this->assertNull($broken->agent_id);
            $this->assertSame(['CA'], SalesRights::query()->sole()->countries_included);
        }
    }
}
