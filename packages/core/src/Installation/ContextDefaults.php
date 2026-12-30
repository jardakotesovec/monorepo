<?php

namespace Pkp\Core\Installation;

use Pkp\Core\Enums\EditorialTaskType;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\EditorialTaskTemplate;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\ReviewerRecommendation;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Support\Localized;

/**
 * What a new context starts with (database/data), and the same in a language
 * that is added later. Everything can be changed by the managers afterwards, so
 * a default never replaces what somebody wrote.
 */
final readonly class ContextDefaults
{
    /** Texts that the system sends as well end with the name of the context, but whoever begins a discussion signs it. */
    private const array WRITTEN_BY_SOMEBODY = ['{$contextSignature}' => '{$signature}'];

    /** By field. An application may do without an abbreviation. */
    private const array TEXTS_OF_SECTION = [
        'title' => 'section.default.title',
        'abbreviation' => 'section.default.abbrev',
        'policy' => 'section.default.policy',
    ];

    public function __construct(private NavigationDefaults $navigation) {}

    /** Everything but the texts in the settings of the context, see texts(). */
    public function create(Context $context): void
    {
        $locales = $context->locales();

        foreach (DefaultText::data('user_groups') as $name => $attributes) {
            $stages = $attributes['stages'] ?? [];
            unset($attributes['stages']);

            $group = $context->userGroups()->create([
                ...$attributes,
                'is_default' => true,
                'name' => DefaultText::in($locales, "default.groups.name.$name"),
                'name_plural' => DefaultText::in($locales, "default.groups.plural.$name"),
                'abbreviation' => DefaultText::in($locales, "default.groups.abbrev.$name"),
                'name_locale_key' => "default.groups.name.$name",
                'abbrev_locale_key' => "default.groups.abbrev.$name",
            ]);

            $group->stages()->createMany(array_map(
                fn ($stage) => ['context_id' => $context->id, 'stage_id' => $stage],
                $stages,
            ));
        }

        $position = 0;

        foreach (DefaultText::data('genres') as $key => $attributes) {
            $context->genres()->create([
                ...$attributes,
                'entry_key' => $key,
                'seq' => $position++,
                'enabled' => true,
                'name' => DefaultText::in($locales, $attributes['name']),
            ]);
        }

        foreach (DefaultText::data('contributor_roles') as $key => $type) {
            $context->contributorRoles()->create([
                'contributor_role_identifier' => $type,
                'name' => DefaultText::in($locales, $key),
            ]);
        }

        foreach (DefaultText::data('reviewer_recommendations') as $key => $type) {
            $context->reviewerRecommendations()->create([
                'status' => true,
                'type' => $type,
                'default_translation_key' => $key,
                'title' => DefaultText::in($locales, $key),
            ]);
        }

        foreach (DefaultText::data('task_templates') as $key => [$stage, $title, $text]) {
            $context->taskTemplates()->create([
                'key' => $key,
                'type' => EditorialTaskType::Discussion,
                'stage_id' => $stage,
                'title' => DefaultText::in($locales, $title),
                'description' => DefaultText::in($locales, $text, self::WRITTEN_BY_SOMEBODY),
            ]);
        }

        // Where a submission needs no section, the managers make those that they want.
        if (Section::isRequired()) {
            $context->sections()->create([
                'seq' => 1,
                'editor_restricted' => false,
                ...DefaultText::data('section'),
                ...array_map(fn (string $key) => DefaultText::in($locales, $key), $this->textsOfSection()),
            ]);
        }

        $this->navigation->create($context);
    }

    /**
     * The default texts for the settings of a context, by field name.
     *
     * @param  list<string>|null  $locales
     * @return array<string, Localized|string|null>
     */
    public function texts(Context $context, ?array $locales = null): array
    {
        $locales ??= $context->locales();
        $texts = [];

        foreach (DefaultText::data('context_texts') as $field => $key) {
            $texts[$field] = Context::field($field)?->localized
                ? new Localized(array_merge(...array_map(
                    fn (string $locale) => DefaultText::in([$locale], $key, $this->values($context, $locale))->all(),
                    $locales,
                )))
                // The signature of emails: name and address of the context are filled in when they are sent.
                : DefaultText::get($key, $context->primary_locale) ?? DefaultText::get($key, config('app.fallback_locale'));
        }

        return $texts;
    }

    /** Give the context the default texts in one more language, where it has none yet. */
    public function addLanguage(Context $context, string $locale): void
    {
        foreach ($this->texts($context, [$locale]) as $field => $text) {
            if ($text instanceof Localized && blank($context->getAttribute($field)->in($locale))) {
                $context->patch([$field => $text->all()]);
            }
        }

        $context->save();
        $this->translateNames($context, $locale);
    }

    /** Replace the texts of the settings in this language by the defaults. */
    public function restoreLanguage(Context $context, string $locale): void
    {
        $context->patch(array_map(
            fn (Localized $text) => $text->all(),
            array_filter($this->texts($context, [$locale]), fn ($text) => $text instanceof Localized),
        ))->save();

        $this->translateNames($context, $locale);
    }

    /**
     * The default texts contain the name and the address of the context. When
     * these change, renew the texts that nobody has edited.
     *
     * @param  Context  $before  as it was before the change
     */
    public function renewTexts(Context $context, Context $before): void
    {
        $old = $this->texts($before, $before->formLocales());

        foreach ($this->texts($context, $context->formLocales()) as $field => $text) {
            $current = $context->getAttribute($field);

            if (! $text instanceof Localized) {
                $context->setAttribute($field, $current === $old[$field] ? $text : $current);

                continue;
            }

            $unedited = array_filter($text->all(), fn (string $locale) => $current->in($locale) === $old[$field]->in($locale)
                && $current->in($locale) !== null, ARRAY_FILTER_USE_KEY);
            $context->patch([$field => $unedited]);
        }

        $context->save();
    }

    private function translateNames(Context $context, string $locale): void
    {
        $context->userGroups()->get()->each(function (UserGroup $group) use ($context, $locale) {
            $this->translate($group, 'name', $group->name_locale_key, $context, $locale);
            $this->translate($group, 'name_plural', str_replace('.name.', '.plural.', $group->name_locale_key ?? ''), $context, $locale);
            $this->translate($group, 'abbreviation', $group->abbrev_locale_key, $context, $locale);
            $group->save();
        });

        $genres = DefaultText::data('genres');
        $context->genres()->get()->each(function (Genre $genre) use ($genres, $context, $locale) {
            $this->translate($genre, 'name', $genres[$genre->entry_key]['name'] ?? null, $context, $locale);
            $genre->save();
        });

        $roles = array_flip(array_map(fn ($type) => $type->value, DefaultText::data('contributor_roles')));
        $context->contributorRoles()->get()->each(function (ContributorRole $role) use ($roles, $context, $locale) {
            $this->translate($role, 'name', $roles[$role->contributor_role_identifier->value] ?? null, $context, $locale);
            $role->save();
        });

        $context->reviewerRecommendations()->get()->each(function (ReviewerRecommendation $recommendation) use ($context, $locale) {
            $this->translate($recommendation, 'title', $recommendation->default_translation_key, $context, $locale);
            $recommendation->save();
        });

        $templates = DefaultText::data('task_templates');
        $context->taskTemplates()->get()->each(function (EditorialTaskTemplate $template) use ($templates, $context, $locale) {
            [, $title, $text] = $templates[$template->key] ?? [null, null, null];
            $this->translate($template, 'title', $title, $context, $locale);
            $this->translate($template, 'description', $text, $context, $locale, self::WRITTEN_BY_SOMEBODY);
            $template->save();
        });

        $context->sections()->get()->each(function (Section $section) use ($context, $locale) {
            foreach ($this->textsOfSection() as $field => $key) {
                $this->translate($section, $field, $key, $context, $locale);
            }

            $section->save();
        });
    }

    /** @return array<string, string> keys of messages by field */
    private function textsOfSection(): array
    {
        return array_intersect_key(self::TEXTS_OF_SECTION, Section::fieldDefinitions());
    }

    /**
     * Only where the text in the main language still is the default. A name the context chose has no translation here.
     *
     * @param  array<string, string>  $values  by placeholder
     */
    private function translate(
        UserGroup|Genre|ContributorRole|ReviewerRecommendation|EditorialTaskTemplate|Section $model,
        string $field,
        ?string $key,
        Context $context,
        string $locale,
        array $values = [],
    ): void {
        $text = $model->getAttribute($field);

        if (blank($key) || filled($text->in($locale))) {
            return;
        }

        $default = $model::field($field)->fromStorage($model::field($field)->toStorage(DefaultText::get($key, $context->primary_locale, $values)));

        if ($default !== null && $text->in($context->primary_locale) === $default) {
            $model->patch([$field => [$locale => DefaultText::get($key, $locale, $values)]]);
        }
    }

    /** @return array<string, string> */
    private function values(Context $context, string $locale): array
    {
        $site = rtrim(config('app.url'), '/');
        $url = config("pkp.journal_urls.$context->path") ?? "$site/$context->path";

        return [
            '{$contextName}' => (string) $context->name->best($locale),
            '{$contextUrl}' => $url,
            '{$submissionGuidelinesUrl}' => "$url/about/submissions",
            '{$indexUrl}/{$contextPath}' => $url,
            '{$indexUrl}' => $site,
            '{$contextPath}' => $context->path,
        ];
    }
}
