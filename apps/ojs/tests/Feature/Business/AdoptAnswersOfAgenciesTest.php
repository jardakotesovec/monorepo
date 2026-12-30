<?php

namespace Tests\Feature\Business;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Doi;
use Pkp\Core\Package;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class AdoptAnswersOfAgenciesTest extends TestCase
{
    use RefreshDatabase;

    public function test_what_the_agencies_said_before_the_upgrade_can_be_read(): void
    {
        $journal = Journal::factory()->create();
        $doi = fn (DoiStatus $status, array $settings) => tap(Doi::factory()->for($journal)->create(['status' => $status]), fn (Doi $doi) => DB::table('doi_settings')->insert(
            array_map(fn (string $name, string $value) => ['doi_id' => $doi->id, 'locale' => '', 'setting_name' => $name, 'setting_value' => $value], array_keys($settings), $settings),
        ));

        $failed = $doi(DoiStatus::Error, [
            'registrationAgency' => 'CrossrefExportPlugin', 'crossrefplugin_batchId' => '_1700000000_3',
            'crossrefplugin_failedMsg' => 'Not <b>found</b> &amp; refused <?xml version="1.0"?><doi_batch>…</doi_batch>', 'crossrefplugin_successMsg' => 'Fine',
        ]);
        $registered = $doi(DoiStatus::Registered, ['registrationAgency' => 'DataciteExportPlugin', 'dataciteplugin_failedMsg' => 'An old error']);
        $kept = $doi(DoiStatus::Error, ['registrationMessage' => 'New', 'crossrefplugin_failedMsg' => 'Old']);

        $migration = require Package::path('database/migrations/2026_02_04_000701_adopt_answers_of_registration_agencies.php');
        $migration->up();
        // Nothing changes when it is run again.
        $migration->up();

        $failed = $failed->fresh();
        $this->assertSame(['crossrefplugin', 'Not found & refused', '_1700000000_3'], [$failed?->registration_agency, $failed?->registration_message, $failed?->registration_reference]);
        $this->assertSame(['dataciteplugin', null], [$registered->fresh()?->registration_agency, $registered->fresh()?->registration_message]);
        $this->assertSame('New', $kept->fresh()?->registration_message);
        $this->assertSame(0, DB::table('doi_settings')->where('setting_name', 'like', '%plugin%')->count());
    }
}
