<?php

namespace Urn;

use InvalidArgumentException;
use Pkp\Core\Extensions\Contracts\PublicIdentifier;
use Pkp\Core\Identifiers\CannotMakeIdentifier;
use Pkp\Core\Identifiers\IdentifiedKinds;
use Pkp\Core\Identifiers\MissingPart;
use Pkp\Core\Identifiers\Pattern;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Plugins\PluginSettings;

/** The prefix of the context, a suffix, and a check digit if the context wants one. */
final readonly class Urn implements PublicIdentifier
{
    /** Where the suffix comes from. */
    public const string DEFAULT = 'default';

    public const string PATTERN = 'pattern';

    public const string MANUAL = 'customId';

    /**
     * @param  list<UrnKind>  $kinds
     * @param  array<string, string>  $reasons  texts by the reasons of MissingPart
     */
    public function __construct(private PluginManager $plugins, private array $kinds, private array $reasons = []) {}

    public function name(): string
    {
        return 'urn';
    }

    public function title(): string
    {
        return __('plugins.pubIds.urn.displayName');
    }

    public function kinds(Context $context): array
    {
        $settings = $this->settings($context);
        $chosen = blank($settings->get('urn_prefix')) ? [] : array_filter($this->kinds, fn (UrnKind $kind) => $settings->get($kind->switch));

        return array_values(array_intersect(array_column(app(IdentifiedKinds::class)->in($context), 'name'), array_column($chosen, 'name')));
    }

    public function isManual(Context $context): bool
    {
        return $this->settings($context)->get('urn_suffix') === self::MANUAL;
    }

    public function make(Model $item, Context $context): string
    {
        $prefix = $this->settings($context)->get('urn_prefix');

        if ($this->isManual($context)) {
            return filled($suffix = $item->getAttribute('urn_suffix'))
                ? $prefix.$suffix
                : throw new CannotMakeIdentifier(__('plugins.pubIds.urn.editor.customSuffixMissing'));
        }

        $isDefault = $this->settings($context)->get('urn_suffix') === self::DEFAULT;

        try {
            return $this->complete($prefix.Pattern::fill($this->pattern($item, $context, $isDefault), $item, $context), $context);
        } catch (MissingPart $missing) {
            throw new CannotMakeIdentifier($isDefault && isset($this->reasons[$missing->reason])
                ? __($this->reasons[$missing->reason])
                : __('plugins.pubIds.urn.editor.missingParts')." ($missing->symbol)");
        }
    }

    public function completion(Context $context): ?string
    {
        return $this->settings($context)->get('urn_check_no') ? __('plugins.pubIds.urn.editor.addCheckNo') : null;
    }

    public function complete(string $value, Context $context): string
    {
        return $this->settings($context)->get('urn_check_no')
            ? $value.(CheckDigit::of($value) ?? throw new CannotMakeIdentifier(__('plugins.pubIds.urn.editor.noCheckNumber')))
            : $value;
    }

    public function problem(string $value, Context $context): ?string
    {
        $prefix = (string) $this->settings($context)->get('urn_prefix');

        return match (true) {
            ! str_starts_with($value, $prefix) || $value === $prefix => __('plugins.pubIds.urn.editor.missingPrefix', ['urnPrefix' => $prefix]),
            preg_match('/[\s?#]/u', $value) === 1 => __('plugins.pubIds.urn.editor.invalidCharacters'),
            default => null,
        };
    }

    public function url(string $value, Context $context): ?string
    {
        $resolver = $this->settings($context)->get('urn_resolver');

        return filled($resolver) ? $resolver.$value : null;
    }

    private function pattern(Model $item, Context $context, bool $isDefault): string
    {
        $kind = array_find($this->kinds, fn (UrnKind $kind) => $item instanceof $kind->model)
            ?? throw new InvalidArgumentException('There are no URNs for a ['.$item::class.'].');

        return $isDefault ? $kind->default : (string) $this->settings($context)->get($kind->pattern);
    }

    private function settings(Context $context): PluginSettings
    {
        return $this->plugins->settings('urn', $context);
    }
}
