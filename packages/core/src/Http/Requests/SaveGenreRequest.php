<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Pkp\Core\Enums\GenreCategory;
use Pkp\Core\Installation\DefaultText;
use Pkp\Core\Models\Genre;
use Pkp\Core\Support\CurrentContext;

final class SaveGenreRequest extends ApiRequest
{
    protected const array ATTRIBUTES = ['key' => 'entry_key', 'isDependent' => 'dependent', 'isSupplementary' => 'supplementary', 'isRequired' => 'required'];

    public function rules(CurrentContext $context): array
    {
        $genre = $this->route('genre');

        return [
            ...$this->fieldRules(Genre::class),
            'key' => $genre?->isDefault() ? ['prohibited'] : [
                'sometimes', 'nullable', 'string', 'max:30', 'regex:/^[a-z0-9]+([\-_][a-z0-9]+)*$/i',
                Rule::unique(Genre::class, 'entry_key')->where('context_id', $context->id())->ignore($genre)
                    // Of those that were deleted, the ones of the application come back with the defaults.
                    ->where(fn (Builder $genres) => $genres->where('enabled', 1)->orWhereIn('entry_key', array_keys(DefaultText::data('genres')))),
            ],
            'category' => [$genre ? 'filled' : 'required', $this->enumRule(GenreCategory::class)],
            'isDependent' => ['boolean'],
            'isSupplementary' => ['boolean'],
            'isRequired' => ['boolean'],
            'supportsFileVariants' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'key.regex' => __('manager.setup.genres.key.alphaNumeric'),
            'key.unique' => __('manager.setup.genres.key.exists'),
        ];
    }

    public function changes(): array
    {
        $changes = parent::changes();

        return [
            ...Arr::except($changes, 'category'),
            ...(isset($changes['category']) ? ['category' => $this->enumCase(GenreCategory::class, $changes['category'])] : []),
        ];
    }
}
