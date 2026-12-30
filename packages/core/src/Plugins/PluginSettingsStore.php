<?php

namespace Pkp\Core\Plugins;

use Illuminate\Database\ConnectionInterface;
use Pkp\Core\Support\SharedCache;

/**
 * Reads and writes the plugin_settings table. All plugins of a context are
 * loaded with one query and kept until one of them changes.
 */
final readonly class PluginSettingsStore
{
    public function __construct(
        private ConnectionInterface $database,
        private SharedCache $cache,
    ) {}

    /** @return array<string, ?string> raw values by setting name */
    public function all(string $plugin, ?int $contextId): array
    {
        return $this->cache->remember($this->cacheKey($contextId), fn () => $this->load($contextId))[$plugin] ?? [];
    }

    /** @param array<string, ?string> $values raw values by setting name; null removes a setting */
    public function write(string $plugin, ?int $contextId, array $values): void
    {
        $this->database->transaction(function () use ($plugin, $contextId, $values): void {
            foreach ($values as $name => $value) {
                $key = ['plugin_name' => $plugin, 'context_id' => $contextId, 'setting_name' => $name];

                // context_id is null for the site, so an upsert would not find the row.
                $value === null
                    ? $this->database->table('plugin_settings')->where($key)->delete()
                    : $this->database->table('plugin_settings')->updateOrInsert($key, ['setting_value' => $value]);
            }
        });

        $this->cache->forget($this->cacheKey($contextId));
    }

    /** @return array<string, array<string, ?string>> */
    private function load(?int $contextId): array
    {
        $settings = [];

        foreach ($this->database->table('plugin_settings')->where('context_id', $contextId)->get() as $row) {
            $settings[$row->plugin_name][$row->setting_name] = $row->setting_value;
        }

        return $settings;
    }

    private function cacheKey(?int $contextId): string
    {
        return 'plugin-settings:'.($contextId ?? 'site');
    }
}
