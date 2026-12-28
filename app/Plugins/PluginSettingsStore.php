<?php

namespace App\Plugins;

use App\Support\SharedCache;
use Illuminate\Database\ConnectionInterface;

/**
 * Reads and writes the plugin_settings table. All plugins of a journal are
 * loaded with one query and kept until one of them changes.
 */
final readonly class PluginSettingsStore
{
    public function __construct(
        private ConnectionInterface $database,
        private SharedCache $cache,
    ) {}

    /** @return array<string, ?string> raw values by setting name */
    public function all(string $plugin, ?int $journalId): array
    {
        return $this->cache->remember($this->cacheKey($journalId), fn () => $this->load($journalId))[$plugin] ?? [];
    }

    /** @param array<string, ?string> $values raw values by setting name; null removes a setting */
    public function write(string $plugin, ?int $journalId, array $values): void
    {
        $this->database->transaction(function () use ($plugin, $journalId, $values): void {
            foreach ($values as $name => $value) {
                $key = ['plugin_name' => $plugin, 'context_id' => $journalId, 'setting_name' => $name];

                // context_id is null for the site, so an upsert would not find the row.
                $value === null
                    ? $this->database->table('plugin_settings')->where($key)->delete()
                    : $this->database->table('plugin_settings')->updateOrInsert($key, ['setting_value' => $value]);
            }
        });

        $this->cache->forget($this->cacheKey($journalId));
    }

    /** @return array<string, array<string, ?string>> */
    private function load(?int $journalId): array
    {
        $settings = [];

        foreach ($this->database->table('plugin_settings')->where('context_id', $journalId)->get() as $row) {
            $settings[$row->plugin_name][$row->setting_name] = $row->setting_value;
        }

        return $settings;
    }

    private function cacheKey(?int $journalId): string
    {
        return 'plugin-settings:'.($journalId ?? 'site');
    }
}
