<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Upgrade\OldContexts;

return new class extends Migration
{
    /** Off in version 3 as long as nobody had decided, and on or "ask the author" today. MetadataRequirement::Off is '0'. */
    private const array OFF = [
        'citations' => '0',
        'editorialStatsEmail' => '0',
        'enableDois' => '0',
        'enableEnrollmentMasthead' => '0',
        'enabledDoiTypes' => '[]',
        'funders' => '0',
        'keywords' => '0',
        'notifyAllAuthors' => '0',
    ];

    public function up(): void
    {
        // Version 3.5 stopped reading these terms. No model knows their kind.
        DB::table('controlled_vocabs')->where('symbolic', 'submissionLanguage')->delete();

        // A draft has not been submitted. It had the day on which it was started.
        DB::table('submissions')->where('submission_progress', '<>', '')->whereNotNull('date_submitted')->update(['date_submitted' => null]);

        OldContexts::keepSettings(self::OFF);
        $this->keepRateLimitOff();
    }

    private function keepRateLimitOff(): void
    {
        $row = ['site_id' => DB::table('site')->value('site_id'), 'locale' => '', 'setting_name' => 'rateLimitEnabled'];

        if (OldContexts::exist() && DB::table('site_settings')->where($row)->doesntExist()) {
            DB::table('site_settings')->insert([...$row, 'setting_value' => '0']);
        }
    }
};
