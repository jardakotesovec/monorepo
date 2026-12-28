<?php

namespace App\Plugins;

use App\Policies\PluginPolicy;
use App\Website\Theme;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Support\Str;
use RuntimeException;

/** What a plugin says about itself in its plugin.json. */
#[UsePolicy(PluginPolicy::class)]
final readonly class Manifest
{
    /**
     * @param  class-string<Plugin>  $provider
     * @param  list<string>  $scripts  built files for the editorial interface, relative to the plugin
     * @param  list<string>  $styles
     * @param  list<string>  $siteScripts  the same for the pages of readers, as modules
     * @param  list<string>  $siteStyles
     */
    private function __construct(
        public string $name,
        public string $title,
        public string $description,
        public string $version,
        public string $namespace,
        public string $provider,
        public string $directory,
        /** Name in the plugin_settings table. Lets a plugin keep the settings of its predecessor. */
        public string $settingsName,
        /** Switched on for the whole site by an administrator, not by each journal. */
        public bool $siteWide,
        public bool $enabledByDefault,
        public array $scripts,
        public array $styles,
        public array $siteScripts,
        public array $siteStyles,
        /** Name of the theme that this theme changes. */
        public ?string $parent,
    ) {}

    public function isTheme(): bool
    {
        return is_a($this->provider, Theme::class, true);
    }

    public static function fromFile(string $file): self
    {
        $data = json_decode((string) file_get_contents($file), true);

        foreach (['name', 'title', 'version', 'namespace', 'provider'] as $required) {
            if (! is_string($data[$required] ?? null) || $data[$required] === '') {
                throw new RuntimeException("[$file] has no \"$required\".");
            }
        }

        if (! preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $data['name'])) {
            throw new RuntimeException("The plugin name \"{$data['name']}\" may only have lowercase letters, digits and hyphens.");
        }

        $namespace = trim($data['namespace'], '\\').'\\';

        return new self(
            name: $data['name'],
            title: $data['title'],
            description: $data['description'] ?? '',
            version: $data['version'],
            namespace: $namespace,
            provider: str_contains($data['provider'], '\\') ? $data['provider'] : $namespace.$data['provider'],
            directory: dirname($file),
            settingsName: $data['settingsName'] ?? Str::lower(str_replace('-', '', $data['name'])).'plugin',
            siteWide: $data['siteWide'] ?? false,
            enabledByDefault: $data['enabledByDefault'] ?? false,
            scripts: $data['scripts'] ?? [],
            styles: $data['styles'] ?? [],
            siteScripts: $data['siteScripts'] ?? [],
            siteStyles: $data['siteStyles'] ?? [],
            parent: $data['parent'] ?? null,
        );
    }

    public function path(string $relative = ''): string
    {
        return rtrim("$this->directory/$relative", '/');
    }
}
