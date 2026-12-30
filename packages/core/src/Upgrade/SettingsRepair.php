<?php

namespace Pkp\Core\Upgrade;

use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Fields\Field;
use Pkp\Core\Fields\FieldType;
use Pkp\Core\Installation\DefaultText;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Support\AssocType;

/**
 * Settings of version 3 that are there, but not in the way in which they are read and written now. The first upgrade puts
 * them right, when the languages and the fields of this version are known.
 */
final readonly class SettingsRepair
{
    public function repair(): void
    {
        $this->translateCodes();

        foreach ([...array_values(AssocType::models()), Site::class] as $model) {
            if (method_exists($model, 'fieldDefinitions')) {
                $this->writeJson($model);
                $this->giveOneValue($model);
                $this->giveLanguage($model);
            }
        }
    }

    /**
     * Where version 3 had no translation it stored the name of the message, "##default.genres.article##", and readers saw
     * that. Now there may be one. Otherwise nothing is stored, and they see the text in another language.
     */
    private function translateCodes(): void
    {
        foreach (Schema::getTableListing(Schema::getCurrentSchemaName(), false) as $table) {
            if (! str_ends_with($table, '_settings') || ! Schema::hasColumns($table, ['locale', 'setting_value'])) {
                continue;
            }

            foreach (DB::table($table)->where('setting_value', 'like', '##%.%##')->distinct()->get(['locale', 'setting_value']) as $code) {
                // A text of somebody can begin and end like this, too.
                if (preg_match('/^##[\w.-]+##$/', $code->setting_value) !== 1) {
                    continue;
                }

                $text = DefaultText::get(trim($code->setting_value, '#'), $code->locale);
                $rows = DB::table($table)->where(['locale' => $code->locale, 'setting_value' => $code->setting_value]);

                // One with a place for a name is for somebody who knows the name.
                $text === null || str_contains($text, '{$') ? $rows->delete() : $rows->update(['setting_value' => $text]);
            }
        }
    }

    /**
     * Early versions had PHP write lists and images, and 3.3 has missed some of them. What cannot be read either way, such
     * as a value that was cut off, is worth nothing.
     *
     * @param  class-string  $model
     */
    private function writeJson(string $model): void
    {
        [$table, $key] = $this->tableOf($model);
        $names = $this->storageNames($model, fn (Field $field) => in_array($field->type, [FieldType::List, FieldType::Object], true));

        foreach (DB::table($table)->whereIn('setting_name', $names)->select(array_filter([$key, 'locale', 'setting_name', 'setting_value']))->cursor() as $row) {
            if (blank($row->setting_value) || json_validate($row->setting_value)) {
                continue;
            }

            $value = @unserialize($row->setting_value, ['allowed_classes' => false]);
            $stored = DB::table($table)->where(Arr::except((array) $row, 'setting_value'));
            is_array($value) ? $stored->update(['setting_value' => json_encode($value)]) : $stored->delete();
        }
    }

    /**
     * What has no languages was stored with one, for example because it had some in an earlier version. If such a field was
     * emptied, its value came back. Of several the one in the main language counts.
     *
     * @param  class-string  $model
     */
    private function giveOneValue(string $model): void
    {
        [$table, $key] = $this->tableOf($model);
        $names = $this->storageNames($model, fn (Field $field) => ! $field->localized);

        foreach (DB::table($table)->whereIn('setting_name', $names)->where('locale', '<>', '')->distinct()->get(array_filter([$key, 'setting_name'])) as $row) {
            $values = DB::table($table)->where((array) $row);

            if ($values->clone()->where('locale', '')->doesntExist()) {
                $languages = $values->clone()->orderBy('locale')->pluck('locale');
                $language = $this->mainLanguage($model, $key === null ? null : $row->$key);
                $values->clone()->where('locale', $languages->contains($language) ? $language : $languages->first())->update(['locale' => '']);
            }

            $values->where('locale', '<>', '')->delete();
        }
    }

    /**
     * The other way round: a text without a language belongs to the main one.
     *
     * @param  class-string  $model
     */
    private function giveLanguage(string $model): void
    {
        [$table, $key] = $this->tableOf($model);
        $names = $this->storageNames($model, fn (Field $field) => $field->localized);

        foreach (DB::table($table)->whereIn('setting_name', $names)->where('locale', '')->get(array_filter([$key, 'setting_name'])) as $row) {
            $value = DB::table($table)->where([...(array) $row, 'locale' => '']);
            $language = $this->mainLanguage($model, $key === null ? null : $row->$key);
            $isThere = DB::table($table)->where([...(array) $row, 'locale' => $language])->exists();
            $isThere ? $value->delete() : $value->update(['locale' => $language]);
        }
    }

    /** @param class-string $model */
    private function mainLanguage(string $model, ?int $id): string
    {
        ['table' => $table, 'key' => $key] = (array) ApplicationDefinition::current()->context();
        $ofContext = $model === Context::class ? DB::table($table)->where($key, $id)->value('primary_locale') : null;

        return $ofContext ?? Site::current()->primary_locale;
    }

    /**
     * @param  class-string  $model
     * @return array{string, ?string} the table and the column of the owner, which the one of the site does without
     */
    private function tableOf(string $model): array
    {
        $instance = new $model;

        return [$instance->getSettingsTable(), $model === Site::class ? null : $instance->getKeyName()];
    }

    /**
     * @param  class-string  $model
     * @param  Closure(Field): bool  $which
     * @return list<string>
     */
    private function storageNames(string $model, Closure $which): array
    {
        $fields = array_filter($model::fieldDefinitions(), fn (Field $field) => $field->store === null && $which($field));

        return array_values(array_map(fn (Field $field) => $field->storageName, $fields));
    }
}
