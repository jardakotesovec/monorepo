<?php

namespace Urn;

use App\Extensions\Contracts\PublicIdentifier;
use App\Fields\Field;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Plugins\Plugin;

/** Uniform Resource Names, e.g. of national libraries. */
final class UrnPlugin extends Plugin
{
    public static function settings(): array
    {
        $text = 'plugins.pubIds.urn.manager.settings';
        $pattern = fn (string $name, string $label) => Field::string($name)->rules('max:255', new SuffixPattern)
            ->onlyIf('urn_suffix', Urn::PATTERN)->label($label)->description("$text.urnSuffixPattern");

        return [
            Field::boolean('for_issues')->storedAs('enableIssueURN')->default(false)->label("$text.enableIssueURN")->description("$text.explainURNs"),
            Field::boolean('for_articles')->storedAs('enablePublicationURN')->default(false)->label("$text.enablePublicationURN"),
            Field::boolean('for_galleys')->storedAs('enableRepresentationURN')->default(false)->label("$text.enableRepresentationURN"),
            Field::string('urn_prefix')->rules('required', 'max:100', new Prefix)
                ->label("$text.urnPrefix")->description("$text.urnPrefix.description"),
            Field::string('urn_suffix')->default(Urn::DEFAULT)->options([
                Urn::DEFAULT => "$text.urnSuffixDefault",
                Urn::PATTERN => "$text.urnSuffix.pattern",
                Urn::MANUAL => "$text.urnSuffixCustomIdentifier",
            ])->label("$text.urnSuffix")->description("$text.urnSuffixDefault.description"),
            $pattern('issue_pattern', "$text.urnSuffixPattern.issues")->storedAs('urnIssueSuffixPattern'),
            $pattern('article_pattern', "$text.urnSuffixPattern.submissions")->storedAs('urnPublicationSuffixPattern'),
            $pattern('galley_pattern', "$text.urnSuffixPattern.representations")->storedAs('urnRepresentationSuffixPattern'),
            Field::boolean('urn_check_no')->default(false)->label("$text.checkNo")->description("$text.checkNo.label"),
            Field::string('urn_resolver')->rules('required', 'url:http,https', 'max:255')
                ->label("$text.urnResolver")->description("$text.urnResolver.description"),
        ];
    }

    public static function checkSettings(array $settings, ?Journal $journal): array
    {
        $text = 'plugins.pubIds.urn.manager.settings';
        $usesPattern = $settings['urn_suffix'] === Urn::PATTERN;
        $lacks = fn (string $kind, string $pattern) => $usesPattern && $settings[$kind] && blank($settings[$pattern]);

        return array_filter([
            'for_issues' => $settings['for_issues'] || $settings['for_articles'] || $settings['for_galleys'] ? null : __("$text.urnObjectsRequired"),
            'issue_pattern' => $lacks('for_issues', 'issue_pattern') ? __("$text.urnIssueSuffixPatternRequired") : null,
            'article_pattern' => $lacks('for_articles', 'article_pattern') ? __("$text.urnPublicationSuffixPatternRequired") : null,
            'galley_pattern' => $lacks('for_galleys', 'galley_pattern') ? __("$text.urnRepresentationSuffixPatternRequired") : null,
        ]);
    }

    public function boot(): void
    {
        foreach ([Publication::class, Galley::class, Issue::class] as $model) {
            $this->addFields($model,
                Field::string('urn')->storedAs('pub-id::other::urn')->readOnly(),
                // Typed in earlier for an item that had no URN yet.
                Field::string('urn_suffix')->readOnly()->hidden(),
            );
        }

        $this->extend(PublicIdentifier::class, Urn::class);
    }
}
