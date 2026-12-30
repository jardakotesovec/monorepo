<?php

namespace Pkp\Core\Plugins;

use Illuminate\Contracts\Translation\Translator;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Translation\PoLoader;

/**
 * What the plugins of the current context, or of the site, bring for the
 * editorial interface: scripts, styles and the messages these show.
 */
final readonly class EditorialPlugins
{
    /** Written by packages/core/resources/js/build/plugin.js: messages of the application that the scripts use. */
    private const string SHARED_MESSAGES = 'dist/editorial.messages.json';

    public function __construct(
        private PluginManager $plugins,
        private PluginFiles $files,
        private PoLoader $messages,
        private Translator $translator,
        private CurrentContext $context,
    ) {}

    /** @return list<array{name: string, title: string, scripts: list<string>, styles: list<string>, messages: array<string, string>}> */
    public function all(): array
    {
        return collect($this->plugins->all())
            ->filter(fn (Manifest $plugin) => $plugin->scripts !== [] && $this->belongsHere($plugin) && $this->plugins->isActive($plugin->name))
            ->map(fn (Manifest $plugin) => [
                'name' => $plugin->name,
                'title' => __($plugin->title),
                'scripts' => $this->files->urls($plugin, $plugin->scripts),
                'styles' => $this->files->urls($plugin, $plugin->styles),
                'messages' => $this->messagesOf($plugin),
            ])
            ->values()
            ->all();
    }

    /** The administration of the site has no use for what plugins do in a context. */
    private function belongsHere(Manifest $plugin): bool
    {
        return $this->context->get() !== null || $plugin->siteWide || $plugin->isTheme();
    }

    /** @return array<string, string> all of the plugin's own ones, in the current language or in English */
    private function messagesOf(Manifest $plugin): array
    {
        $own = array_keys($this->messages->only(...$plugin->messages())->messages('en'));
        $shared = is_file($file = $plugin->path(self::SHARED_MESSAGES)) ? json_decode((string) file_get_contents($file), true) : [];
        $messages = [];

        foreach ([...$own, ...(is_array($shared) ? $shared : [])] as $key) {
            $messages[$key] = $this->translator->get($key);
        }

        return $messages;
    }
}
