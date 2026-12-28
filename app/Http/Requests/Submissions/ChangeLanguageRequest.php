<?php

namespace App\Http\Requests\Submissions;

use App\Enums\MetadataRequirement;
use App\Fields\Field;
use App\Http\Requests\ApiRequest;
use App\Models\Publication;
use App\Publications\MetadataFields;
use App\Publications\ProblemList;
use App\Publications\TextRules;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** The new language, with what the article has to have in it: `{"locale": "fr_CA", "title": "…", "abstract": "…"}` */
final class ChangeLanguageRequest extends ApiRequest
{
    public function rules(): array
    {
        $journal = $this->route('submission')->journal;

        return [
            'locale' => ['required', Rule::in($journal->submissionLocales())],
            ...collect($this->fieldNames())->mapWithKeys(fn (string $name) => [
                Str::camel($name) => ['nullable', in_array($name, ['keywords', 'subjects', 'disciplines', 'supporting_agencies'], true) ? 'array' : 'string'],
            ]),
        ];
    }

    /** @return list<\Closure> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $locale = $this->validated('locale');
            $submission = (clone $this->route('submission'))->fill(['locale' => $locale]);
            $publication = (clone $submission->currentPublication)->setRelation('submission', $submission)->patch(Arr::map($this->texts(), fn (mixed $text) => [$locale => $text]));
            app(TextRules::class)->check($publication, $problems = new ProblemList);

            foreach ($problems->all() as $key => $messages) {
                if (str_ends_with($key, ".$locale")) {
                    $validator->errors()->add(Str::beforeLast($key, '.'), $messages[0]);
                }
            }

            foreach ($this->required() as $name) {
                if (blank($publication->getAttribute($name)->in($locale))) {
                    $validator->errors()->add(Str::camel($name), __('validator.required'));
                }
            }
        }];
    }

    /** @return array<string, mixed> in the new language, by attribute name */
    public function texts(): array
    {
        return Arr::except($this->changes(), 'locale');
    }

    /** @return list<string> texts of an article in its own language */
    private function fieldNames(): array
    {
        $metadata = new MetadataFields($this->route('submission')->journal)->all();
        $texts = array_filter(array_keys($metadata), fn (string $name) => $metadata[$name]->isEnabled() && $this->field($name)?->localized);

        return ['title', 'subtitle', 'prefix', 'abstract', ...array_values($texts)];
    }

    /** @return list<string> */
    private function required(): array
    {
        $metadata = new MetadataFields($this->route('submission')->journal);

        return array_values(array_filter(
            array_diff($this->fieldNames(), ['title', 'subtitle', 'prefix', 'abstract']),
            fn (string $name) => $metadata->requirement($name) === MetadataRequirement::Required,
        ));
    }

    private function field(string $name): ?Field
    {
        return Publication::field($name);
    }
}
