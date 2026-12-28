<?php

namespace App\Installation;

use App\Enums\EditorialTaskType;
use App\Models\ContributorRole;
use App\Models\EditorialTaskTemplate;
use App\Models\Genre;
use App\Models\Journal;
use App\Models\ReviewerRecommendation;
use App\Models\Section;
use App\Models\UserGroup;
use App\Support\Localized;

/**
 * What a new journal starts with (database/data), and the same in a language
 * that is added later. Everything can be changed by the managers afterwards, so
 * a default never replaces what somebody wrote.
 */
final readonly class JournalDefaults
{
    /** Texts that the system sends as well end with the name of the journal, but whoever begins a discussion signs it. */
    private const array WRITTEN_BY_SOMEBODY = ['{$contextSignature}' => '{$signature}'];

    public function __construct(private NavigationDefaults $navigation) {}

    /** Everything but the texts in the settings of the journal, see texts(). */
    public function create(Journal $journal): void
    {
        $locales = $journal->locales();

        foreach (DefaultText::data('user_groups') as $name => $attributes) {
            $stages = $attributes['stages'] ?? [];
            unset($attributes['stages']);

            $group = $journal->userGroups()->create([
                ...$attributes,
                'is_default' => true,
                'name' => DefaultText::in($locales, "default.groups.name.$name"),
                'name_plural' => DefaultText::in($locales, "default.groups.plural.$name"),
                'abbreviation' => DefaultText::in($locales, "default.groups.abbrev.$name"),
                'name_locale_key' => "default.groups.name.$name",
                'abbrev_locale_key' => "default.groups.abbrev.$name",
            ]);

            $group->stages()->createMany(array_map(
                fn ($stage) => ['context_id' => $journal->id, 'stage_id' => $stage],
                $stages,
            ));
        }

        $position = 0;

        foreach (DefaultText::data('genres') as $key => $attributes) {
            $journal->genres()->create([
                ...$attributes,
                'entry_key' => $key,
                'seq' => $position++,
                'enabled' => true,
                'name' => DefaultText::in($locales, $attributes['name']),
            ]);
        }

        foreach (DefaultText::data('contributor_roles') as $key => $type) {
            $journal->contributorRoles()->create([
                'contributor_role_identifier' => $type,
                'name' => DefaultText::in($locales, $key),
            ]);
        }

        foreach (DefaultText::data('reviewer_recommendations') as $key => $type) {
            $journal->reviewerRecommendations()->create([
                'status' => true,
                'type' => $type,
                'default_translation_key' => $key,
                'title' => DefaultText::in($locales, $key),
            ]);
        }

        foreach (DefaultText::data('task_templates') as $key => [$stage, $title, $text]) {
            $journal->taskTemplates()->create([
                'key' => $key,
                'type' => EditorialTaskType::Discussion,
                'stage_id' => $stage,
                'title' => DefaultText::in($locales, $title),
                'description' => DefaultText::in($locales, $text, self::WRITTEN_BY_SOMEBODY),
            ]);
        }

        $journal->sections()->create([
            'seq' => 1,
            'editor_restricted' => false,
            'meta_indexed' => true,
            'meta_reviewed' => true,
            'title' => DefaultText::in($locales, 'section.default.title'),
            'abbreviation' => DefaultText::in($locales, 'section.default.abbrev'),
            'policy' => DefaultText::in($locales, 'section.default.policy'),
        ]);

        $this->navigation->create($journal);
    }

    /**
     * The default texts for the settings of a journal, by field name.
     *
     * @param  list<string>|null  $locales
     * @return array<string, Localized|string|null>
     */
    public function texts(Journal $journal, ?array $locales = null): array
    {
        $locales ??= $journal->locales();
        $texts = [];

        foreach (DefaultText::data('journal_texts') as $field => $key) {
            $texts[$field] = Journal::field($field)?->localized
                ? new Localized(array_merge(...array_map(
                    fn (string $locale) => DefaultText::in([$locale], $key, $this->values($journal, $locale))->all(),
                    $locales,
                )))
                // The signature of emails: name and address of the journal are filled in when they are sent.
                : DefaultText::get($key, $journal->primary_locale) ?? DefaultText::get($key, config('app.fallback_locale'));
        }

        return $texts;
    }

    /** Give the journal the default texts in one more language, where it has none yet. */
    public function addLanguage(Journal $journal, string $locale): void
    {
        foreach ($this->texts($journal, [$locale]) as $field => $text) {
            if ($text instanceof Localized && blank($journal->getAttribute($field)->in($locale))) {
                $journal->patch([$field => $text->all()]);
            }
        }

        $journal->save();
        $this->translateNames($journal, $locale);
    }

    /** Replace the texts of the settings in this language by the defaults. */
    public function restoreLanguage(Journal $journal, string $locale): void
    {
        $journal->patch(array_map(
            fn (Localized $text) => $text->all(),
            array_filter($this->texts($journal, [$locale]), fn ($text) => $text instanceof Localized),
        ))->save();

        $this->translateNames($journal, $locale);
    }

    /**
     * The default texts contain the name and the address of the journal. When
     * these change, renew the texts that nobody has edited.
     *
     * @param  Journal  $before  as it was before the change
     */
    public function renewTexts(Journal $journal, Journal $before): void
    {
        $old = $this->texts($before, $before->formLocales());

        foreach ($this->texts($journal, $journal->formLocales()) as $field => $text) {
            $current = $journal->getAttribute($field);

            if (! $text instanceof Localized) {
                $journal->setAttribute($field, $current === $old[$field] ? $text : $current);

                continue;
            }

            $unedited = array_filter($text->all(), fn (string $locale) => $current->in($locale) === $old[$field]->in($locale)
                && $current->in($locale) !== null, ARRAY_FILTER_USE_KEY);
            $journal->patch([$field => $unedited]);
        }

        $journal->save();
    }

    private function translateNames(Journal $journal, string $locale): void
    {
        $journal->userGroups()->get()->each(function (UserGroup $group) use ($journal, $locale) {
            $this->translate($group, 'name', $group->name_locale_key, $journal, $locale);
            $this->translate($group, 'name_plural', str_replace('.name.', '.plural.', $group->name_locale_key ?? ''), $journal, $locale);
            $this->translate($group, 'abbreviation', $group->abbrev_locale_key, $journal, $locale);
            $group->save();
        });

        $genres = DefaultText::data('genres');
        $journal->genres()->get()->each(function (Genre $genre) use ($genres, $journal, $locale) {
            $this->translate($genre, 'name', $genres[$genre->entry_key]['name'] ?? null, $journal, $locale);
            $genre->save();
        });

        $roles = array_flip(array_map(fn ($type) => $type->value, DefaultText::data('contributor_roles')));
        $journal->contributorRoles()->get()->each(function (ContributorRole $role) use ($roles, $journal, $locale) {
            $this->translate($role, 'name', $roles[$role->contributor_role_identifier->value] ?? null, $journal, $locale);
            $role->save();
        });

        $journal->reviewerRecommendations()->get()->each(function (ReviewerRecommendation $recommendation) use ($journal, $locale) {
            $this->translate($recommendation, 'title', $recommendation->default_translation_key, $journal, $locale);
            $recommendation->save();
        });

        $templates = DefaultText::data('task_templates');
        $journal->taskTemplates()->get()->each(function (EditorialTaskTemplate $template) use ($templates, $journal, $locale) {
            [, $title, $text] = $templates[$template->key] ?? [null, null, null];
            $this->translate($template, 'title', $title, $journal, $locale);
            $this->translate($template, 'description', $text, $journal, $locale, self::WRITTEN_BY_SOMEBODY);
            $template->save();
        });

        $journal->sections()->get()->each(function (Section $section) use ($journal, $locale) {
            $this->translate($section, 'title', 'section.default.title', $journal, $locale);
            $this->translate($section, 'abbreviation', 'section.default.abbrev', $journal, $locale);
            $this->translate($section, 'policy', 'section.default.policy', $journal, $locale);
            $section->save();
        });
    }

    /**
     * Only where the text in the main language still is the default. A name the journal chose has no translation here.
     *
     * @param  array<string, string>  $values  by placeholder
     */
    private function translate(
        UserGroup|Genre|ContributorRole|ReviewerRecommendation|EditorialTaskTemplate|Section $model,
        string $field,
        ?string $key,
        Journal $journal,
        string $locale,
        array $values = [],
    ): void {
        $text = $model->getAttribute($field);

        if (blank($key) || filled($text->in($locale))) {
            return;
        }

        $default = $model::field($field)->fromStorage($model::field($field)->toStorage(DefaultText::get($key, $journal->primary_locale, $values)));

        if ($default !== null && $text->in($journal->primary_locale) === $default) {
            $model->patch([$field => [$locale => DefaultText::get($key, $locale, $values)]]);
        }
    }

    /** @return array<string, string> */
    private function values(Journal $journal, string $locale): array
    {
        $site = rtrim(config('app.url'), '/');
        $url = config("ojs.journal_urls.$journal->path") ?? "$site/$journal->path";

        return [
            '{$contextName}' => (string) $journal->name->best($locale),
            '{$contextUrl}' => $url,
            '{$submissionGuidelinesUrl}' => "$url/about/submissions",
            '{$indexUrl}/{$contextPath}' => $url,
            '{$indexUrl}' => $site,
            '{$contextPath}' => $journal->path,
        ];
    }
}
