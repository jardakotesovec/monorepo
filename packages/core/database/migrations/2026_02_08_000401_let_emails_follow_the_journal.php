<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;

/**
 * Two things that emails do in another way than in version 3:
 *
 * A text that a journal has emptied stays empty. Until now the installed one
 * came back, so this is what these journals go on with.
 *
 * The signature of a new journal has placeholders for its name and address.
 * Until now it had a copy, which stayed when the site moved.
 */
return new class extends Migration
{
    public function up(): void
    {
        ['table' => $contexts, 'key' => $key] = (array) ApplicationDefinition::current()->context();
        $settings = Str::singular($contexts).'_settings';

        DB::table('email_templates_settings')
            ->whereIn('setting_name', ['name', 'subject', 'body'])
            ->where(fn ($query) => $query->whereNull('setting_value')->orWhere('setting_value', ''))
            ->delete();

        $names = DB::table($settings)->where('setting_name', 'name')->get()->groupBy($key);
        $signatures = DB::table($settings)
            ->join($contexts, "$contexts.$key", "$settings.$key")
            ->where('setting_name', 'emailSignature')
            ->get(["$contexts.$key as id", 'path', 'setting_value']);

        foreach ($signatures as $signature) {
            $ofContext = ($names[$signature->id] ?? collect())->pluck('setting_value')
                ->flatMap(fn (?string $name) => [preg_quote((string) $name, '~'), preg_quote(e((string) $name), '~')])
                ->filter()->unique()->implode('|');

            // Only a link to the home page that has the name of the journal as its text.
            $text = $ofContext === '' ? null : preg_replace(
                '~(<a\s[^>]*href=")https?://[^"]*/'.preg_quote($signature->path, '~').'/?("[^>]*>)(?:'.$ofContext.')</a>~u',
                '$1{$contextUrl}$2{$contextName}</a>',
                (string) $signature->setting_value,
            );

            if ($text !== null && $text !== $signature->setting_value) {
                DB::table($settings)->where([$key => $signature->id, 'setting_name' => 'emailSignature'])->update(['setting_value' => $text]);
            }
        }
    }
};
