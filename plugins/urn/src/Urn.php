<?php

namespace Urn;

use App\Enums\IdentifiedKind;
use App\Extensions\Contracts\PublicIdentifier;
use App\Identifiers\CannotMakeIdentifier;
use App\Identifiers\MissingPart;
use App\Identifiers\Pattern;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\SubmissionFile;
use App\Plugins\PluginManager;
use App\Plugins\PluginSettings;

/** The prefix of the journal, a suffix, and a check digit if the journal wants one. */
final readonly class Urn implements PublicIdentifier
{
    /** Where the suffix comes from. */
    public const string DEFAULT = 'default';

    public const string PATTERN = 'pattern';

    public const string MANUAL = 'customId';

    public function __construct(private PluginManager $plugins) {}

    public function name(): string
    {
        return 'urn';
    }

    public function title(): string
    {
        return __('plugins.pubIds.urn.displayName');
    }

    public function kinds(Journal $journal): array
    {
        $settings = $this->settings($journal);

        return blank($settings->get('urn_prefix')) ? [] : array_values(array_filter([
            $settings->get('for_articles') ? IdentifiedKind::Publication : null,
            $settings->get('for_galleys') ? IdentifiedKind::Galley : null,
            $settings->get('for_issues') ? IdentifiedKind::Issue : null,
        ]));
    }

    public function isManual(Journal $journal): bool
    {
        return $this->settings($journal)->get('urn_suffix') === self::MANUAL;
    }

    public function make(Publication|Galley|SubmissionFile|Issue $item, Journal $journal): string
    {
        $prefix = $this->settings($journal)->get('urn_prefix');

        if ($this->isManual($journal)) {
            return filled($suffix = $item->getAttribute('urn_suffix'))
                ? $prefix.$suffix
                : throw new CannotMakeIdentifier(__('plugins.pubIds.urn.editor.customSuffixMissing'));
        }

        $isDefault = $this->settings($journal)->get('urn_suffix') === self::DEFAULT;

        try {
            return $this->complete($prefix.Pattern::fill($this->pattern($item, $journal, $isDefault), $item, $journal), $journal);
        } catch (MissingPart $missing) {
            throw new CannotMakeIdentifier($isDefault && $missing->needsIssue
                ? __('plugins.pubIds.urn.editor.missingIssue')
                : __('plugins.pubIds.urn.editor.missingParts')." ($missing->symbol)");
        }
    }

    public function completion(Journal $journal): ?string
    {
        return $this->settings($journal)->get('urn_check_no') ? __('plugins.pubIds.urn.editor.addCheckNo') : null;
    }

    public function complete(string $value, Journal $journal): string
    {
        return $this->settings($journal)->get('urn_check_no')
            ? $value.(CheckDigit::of($value) ?? throw new CannotMakeIdentifier(__('plugins.pubIds.urn.editor.noCheckNumber')))
            : $value;
    }

    public function problem(string $value, Journal $journal): ?string
    {
        $prefix = (string) $this->settings($journal)->get('urn_prefix');

        return match (true) {
            ! str_starts_with($value, $prefix) || $value === $prefix => __('plugins.pubIds.urn.editor.missingPrefix', ['urnPrefix' => $prefix]),
            preg_match('/[\s?#]/u', $value) === 1 => __('plugins.pubIds.urn.editor.invalidCharacters'),
            default => null,
        };
    }

    public function url(string $value, Journal $journal): ?string
    {
        $resolver = $this->settings($journal)->get('urn_resolver');

        return filled($resolver) ? $resolver.$value : null;
    }

    private function pattern(Publication|Galley|SubmissionFile|Issue $item, Journal $journal, bool $isDefault): string
    {
        [$setting, $default] = match (true) {
            $item instanceof Issue => ['issue_pattern', '%j.v%vi%i'],
            $item instanceof Publication => ['article_pattern', '%j.v%vi%i.%a'],
            default => ['galley_pattern', '%j.v%vi%i.%a.g%g'],
        };

        return $isDefault ? $default : (string) $this->settings($journal)->get($setting);
    }

    private function settings(Journal $journal): PluginSettings
    {
        return $this->plugins->settings('urn', $journal);
    }
}
