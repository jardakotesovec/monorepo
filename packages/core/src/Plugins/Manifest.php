<?php

namespace Pkp\Core\Plugins;

use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Support\Str;
use JsonException;
use Pkp\Core\Policies\PluginPolicy;
use Pkp\Core\Website\Theme;
use RuntimeException;
use Throwable;

/** What a plugin says about itself in its plugin.json. */
#[UsePolicy(PluginPolicy::class)]
final readonly class Manifest
{
    /** A wrong one would otherwise be an error of PHP that does not say where to look. */
    private const array TYPES = [
        'description' => 'string', 'settingsName' => 'string', 'parent' => 'string', 'siteWide' => 'bool', 'enabledByDefault' => 'bool',
        'scripts' => 'array', 'styles' => 'array', 'siteScripts' => 'array', 'siteStyles' => 'array', 'compatible' => 'array',
    ];

    /**
     * @param  string  $namespace  of the classes in src
     * @param  class-string<Plugin>  $provider
     * @param  string  $app  the application that has loaded it: ojs, omp or ops
     * @param  list<string>  $scripts  built files for the editorial interface, relative to the plugin
     * @param  list<string>  $styles
     * @param  list<string>  $siteScripts  the same for the pages of readers, as modules
     * @param  list<string>  $siteStyles
     * @param  list<string>  $compatible  versions of the application that it was tried with, e.g. "4.0". None if it does not say
     */
    private function __construct(
        public string $name,
        public string $title,
        public string $description,
        public string $version,
        public string $namespace,
        public string $provider,
        public string $directory,
        private string $app,
        /** Name in the plugin_settings table. Lets a plugin keep the settings of its predecessor. */
        public string $settingsName,
        /** Switched on for the whole site by an administrator, not by each context. */
        public bool $siteWide,
        public bool $enabledByDefault,
        public array $scripts,
        public array $styles,
        public array $siteScripts,
        public array $siteStyles,
        public array $compatible,
        /** Name of the theme that this theme changes. */
        public ?string $parent,
    ) {}

    public function isTheme(): bool
    {
        try {
            return is_a($this->provider, Theme::class, true);
        } catch (Throwable) {
            // PHP cannot read the class. The plugin manager has said so when it wanted to load the plugin.
            return false;
        }
    }

    /**
     * @param  string  $app  the application that wants to load it: ojs, omp or ops
     * @return self|null null if the plugin is for others
     *
     * @throws RuntimeException that says what is wrong with the file
     */
    public static function fromFile(string $file, string $app): ?self
    {
        try {
            $data = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException("[$file] is not valid JSON: {$exception->getMessage()}.", previous: $exception);
        }

        if (! is_array($data['apps'] ?? null) || $data['apps'] === []) {
            throw new RuntimeException("[$file] does not say in \"apps\" for which applications it is, e.g. [\"ojs\", \"omp\"].");
        }

        if (! in_array($app, $data['apps'], true)) {
            return null;
        }

        // A plugin that differs has one provider for each application.
        $data['provider'] = is_array($data['provider'] ?? null) ? $data['provider'][$app] ?? null : $data['provider'] ?? null;

        foreach (['name', 'title', 'version', 'namespace', 'provider'] as $required) {
            if (! is_string($data[$required] ?? null) || $data[$required] === '') {
                throw new RuntimeException("[$file] has no \"$required\".");
            }
        }

        if (strlen($data['name']) > 60 || ! preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/D', $data['name'])) {
            throw new RuntimeException("The plugin name \"{$data['name']}\" may only have lowercase letters, digits and hyphens, and at most 60 of them.");
        }

        foreach (array_intersect_key(self::TYPES, $data) as $key => $type) {
            $value = $data[$key];

            if ($value !== null && (get_debug_type($value) !== $type || (is_array($value) && array_filter($value, is_string(...)) !== $value))) {
                throw new RuntimeException("[$file]: \"$key\" has to be ".['string' => 'a text', 'bool' => 'true or false', 'array' => 'a list of texts'][$type].'.');
            }
        }

        $namespace = trim($data['namespace'], '\\').'\\';

        return new self(
            name: $data['name'],
            title: $data['title'],
            description: $data['description'] ?? '',
            version: $data['version'],
            namespace: $namespace,
            provider: str_starts_with($data['provider'], $namespace) ? $data['provider'] : $namespace.$data['provider'],
            directory: dirname($file),
            app: $app,
            settingsName: $data['settingsName'] ?? Str::lower(str_replace('-', '', $data['name'])).'plugin',
            siteWide: $data['siteWide'] ?? false,
            enabledByDefault: $data['enabledByDefault'] ?? false,
            scripts: $data['scripts'] ?? [],
            styles: $data['styles'] ?? [],
            siteScripts: $data['siteScripts'] ?? [],
            siteStyles: $data['siteStyles'] ?? [],
            compatible: $data['compatible'] ?? [],
            parent: $data['parent'] ?? null,
        );
    }

    /** Whether its author has tried it with this version of the application, or does not say with which. "4.0" stands for 4.0.3 too. */
    public function isTriedWith(string $version): bool
    {
        return $this->compatible === [] || array_any($this->compatible, fn (string $tried) => str_starts_with("$version.", "$tried."));
    }

    /** @return list<string> directories with {locale}/*.po. The second has what is said in the words of this application */
    public function messages(): array
    {
        return array_values(array_filter([$this->path('lang'), $this->path("lang-$this->app")], is_dir(...)));
    }

    public function path(string $relative = ''): string
    {
        return rtrim("$this->directory/$relative", '/');
    }
}
