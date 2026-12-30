<?php

namespace Urn;

use Illuminate\Contracts\Foundation\Application;
use Pkp\Core\Extensions\Contracts\PublicIdentifier;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context;
use Pkp\Core\Plugins\Plugin;
use Pkp\Core\Plugins\PluginManager;

/** Uniform Resource Names, e.g. of national libraries. Each application says what can have one. */
abstract class UrnPlugin extends Plugin
{
    /** The letters of the symbols that a pattern can have. */
    protected const string SYMBOLS = '';

    /** @var array<string, string> texts by the reasons of MissingPart, shown when a default pattern cannot be filled */
    protected const array REASONS = [];

    /** @return list<UrnKind> in the order of the settings */
    abstract protected static function kinds(): array;

    public static function settings(): array
    {
        $text = 'plugins.pubIds.urn.manager.settings';
        $switches = array_map(fn (UrnKind $kind) => Field::boolean($kind->switch)->storedAs("enable{$kind->storedAs}URN")->default(false)
            ->label("$text.enable{$kind->storedAs}URN"), static::kinds());
        $switches[0]->description("$text.explainURNs");
        $patterns = array_map(fn (UrnKind $kind) => Field::string($kind->pattern)->storedAs("urn{$kind->storedAs}SuffixPattern")
            ->rules('max:255', new SuffixPattern(static::SYMBOLS))->onlyIf('urn_suffix', Urn::PATTERN)
            ->label("$text.urnSuffixPattern.$kind->texts")->description("$text.urnSuffixPattern"), static::kinds());

        return [
            ...$switches,
            Field::string('urn_prefix')->rules('required', 'max:100', new Prefix)
                ->label("$text.urnPrefix")->description("$text.urnPrefix.description"),
            Field::string('urn_suffix')->default(Urn::DEFAULT)->options([
                Urn::DEFAULT => "$text.urnSuffixDefault",
                Urn::PATTERN => "$text.urnSuffix.pattern",
                Urn::MANUAL => "$text.urnSuffixCustomIdentifier",
            ])->label("$text.urnSuffix")->description("$text.urnSuffixDefault.description"),
            ...$patterns,
            Field::boolean('urn_check_no')->default(false)->label("$text.checkNo")->description("$text.checkNo.label"),
            Field::string('urn_resolver')->rules('required', 'url:http,https', 'max:255')
                ->label("$text.urnResolver")->description("$text.urnResolver.description"),
        ];
    }

    public static function checkSettings(array $settings, ?Context $context): array
    {
        $text = 'plugins.pubIds.urn.manager.settings';
        $kinds = static::kinds();
        $chosen = array_filter($kinds, fn (UrnKind $kind) => $settings[$kind->switch]);

        if ($chosen === []) {
            return [$kinds[0]->switch => __("$text.urnObjectsRequired")];
        }

        $lacking = array_filter($chosen, fn (UrnKind $kind) => $settings['urn_suffix'] === Urn::PATTERN && blank($settings[$kind->pattern]));

        return array_combine(
            array_column($lacking, 'pattern'),
            array_map(fn (UrnKind $kind) => __("$text.urn{$kind->storedAs}SuffixPatternRequired"), $lacking),
        );
    }

    public function register(): void
    {
        $this->app->bind(Urn::class, fn (Application $app) => new Urn($app->make(PluginManager::class), static::kinds(), static::REASONS));
    }

    public function boot(): void
    {
        foreach (static::kinds() as $kind) {
            $this->addFields($kind->model,
                Field::string('urn')->storedAs('pub-id::other::urn')->readOnly(),
                // Typed in earlier for an item that had no URN yet.
                Field::string('urn_suffix')->readOnly()->hidden(),
            );
        }

        $this->extend(PublicIdentifier::class, Urn::class);
    }
}
