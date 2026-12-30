<?php

namespace Pkp\Core\Upgrade;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;

/**
 * Contexts that began with version 3, for migrations. Where nobody had decided, version 3 read a setting or the switch of
 * a plugin as "off", and today the default applies. What it meant then is written down, so that nothing changes by itself.
 */
final class OldContexts
{
    /** @param array<string, string> $values as they are stored, by the name in the database */
    public static function keepSettings(array $values): void
    {
        $context = ApplicationDefinition::current()->context();
        $table = Str::singular($context->table).'_settings';

        foreach ($values as $name => $value) {
            DB::table($table)->where('setting_name', $name)->where(fn ($query) => $query->whereNull('setting_value')->orWhere('setting_value', ''))->delete();
            $decided = DB::table($table)->where('setting_name', $name)->pluck($context->key);

            DB::table($table)->insert(self::ids()->diff($decided)->map(fn (int $id) => [
                $context->key => $id, 'locale' => '', 'setting_name' => $name, 'setting_value' => $value,
            ])->values()->all());
        }
    }

    /** @param list<string> $plugins by their name in plugin_settings */
    public static function keepPluginsOff(array $plugins): void
    {
        foreach ($plugins as $plugin) {
            $decided = DB::table('plugin_settings')->where(['plugin_name' => $plugin, 'setting_name' => 'enabled'])->pluck('context_id');

            DB::table('plugin_settings')->insert(self::ids()->diff($decided)->map(fn (int $id) => [
                'plugin_name' => $plugin, 'context_id' => $id, 'setting_name' => 'enabled', 'setting_value' => '0',
            ])->values()->all());
        }
    }

    /** A fact, not a number: this version may be called 3.6, too. */
    public static function exist(): bool
    {
        return DB::table('migrations')->where('batch', Baseline::BEFORE_ANY_BATCH)->exists();
    }

    /** @return Collection<int, int> */
    private static function ids(): Collection
    {
        $context = ApplicationDefinition::current()->context();

        return self::exist() ? DB::table($context->table)->pluck($context->key) : collect();
    }
}
