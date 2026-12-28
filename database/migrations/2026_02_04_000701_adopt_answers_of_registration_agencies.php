<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Each agency kept its answers under names of its own, and signed the DOIs with
 * another name than the one that the journal has in its settings.
 */
return new class extends Migration
{
    private const int LIMIT = 2000;

    /** DoiStatus::Error */
    private const int ERROR = 4;

    public function up(): void
    {
        foreach (['CrossrefExportPlugin' => 'crossrefplugin', 'DataciteExportPlugin' => 'dataciteplugin'] as $signature => $name) {
            DB::table('doi_settings')->where('setting_name', 'registrationAgency')->where('setting_value', $signature)->update(['setting_value' => $name]);
        }

        $names = ['crossrefplugin_failedMsg', 'dataciteplugin_failedMsg', 'crossrefplugin_successMsg', 'crossrefplugin_batchId'];

        DB::table('dois')->whereIn('doi_id', DB::table('doi_settings')->whereIn('setting_name', $names)->select('doi_id'))
            ->select(['doi_id', 'status'])
            ->chunkById(500, function (Collection $dois) use ($names) {
                $settings = DB::table('doi_settings')->whereIn('doi_id', $dois->pluck('doi_id'))
                    ->whereIn('setting_name', [...$names, 'registrationMessage', 'registrationReference'])
                    ->whereNotNull('setting_value')->where('setting_value', '<>', '')
                    ->get()->groupBy('doi_id')->map(fn (Collection $rows) => $rows->pluck('setting_value', 'setting_name'));

                foreach ($dois as $doi) {
                    $stored = $settings[$doi->doi_id] ?? collect();
                    $failure = $stored['crossrefplugin_failedMsg'] ?? $stored['dataciteplugin_failedMsg'] ?? null;
                    $message = (int) $doi->status === self::ERROR ? $failure : $stored['crossrefplugin_successMsg'] ?? null;

                    DB::table('doi_settings')->insert(collect([
                        'registrationMessage' => $message === null ? null : $this->plain($message),
                        'registrationReference' => $stored['crossrefplugin_batchId'] ?? null,
                    ])
                        ->filter(fn (?string $value, string $name) => $value !== null && ! isset($stored[$name]))
                        ->map(fn (string $value, string $name) => ['doi_id' => $doi->doi_id, 'locale' => '', 'setting_name' => $name, 'setting_value' => $value])
                        ->values()->all());
                }
            }, 'doi_id');

        DB::table('doi_settings')->whereIn('setting_name', $names)->delete();
    }

    /** The whole answer of the service followed the message, and there were links in it. */
    private function plain(string $message): string
    {
        $message = preg_replace('/\s*<\?xml.*$/s', '', $message);

        return mb_substr(trim(html_entity_decode(strip_tags($message), ENT_QUOTES | ENT_HTML5)), 0, self::LIMIT);
    }
};
