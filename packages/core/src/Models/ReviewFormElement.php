<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Pkp\Core\Enums\ReviewFormElementType;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;
use Pkp\Core\Support\Localized;

/** A question of a review form. `included` says that the author sees the answer. */
final class ReviewFormElement extends Model
{
    use HasFactory, HasSettings;

    protected $primaryKey = 'review_form_element_id';

    protected function casts(): array
    {
        return [
            'seq' => 'float',
            'element_type' => ReviewFormElementType::class,
            'required' => 'boolean',
            'included' => 'boolean',
        ];
    }

    public static function fields(): array
    {
        return [
            Field::html('question')->localized()->rules('required'),
            Field::html('description')->localized(),

            // Not a list: keys have gaps where an option was deleted. See chosen() for what answers refer to.
            Field::object('possible_responses')->localized()
                ->description('The options to choose from, by number.'),
        ];
    }

    /**
     * The options by the number that an answer stores.
     *
     * @return array<int, array<string, string>> text by locale
     */
    public function options(): array
    {
        $options = [];

        foreach ($this->possible_responses->all() as $locale => $texts) {
            ksort($texts);

            // Checkboxes and radio buttons are numbered by position, only a dropdown by key.
            foreach ($this->element_type === ReviewFormElementType::Dropdown ? $texts : array_values($texts) as $number => $text) {
                $options[$number][$locale] = $text;
            }
        }

        ksort($options);

        return $options;
    }

    /** @return list<array{value: int, label: Localized}> for a client that shows the question */
    public function optionList(): array
    {
        return array_map(
            fn (int $value, array $texts) => ['value' => $value, 'label' => new Localized($texts)],
            array_keys($this->options()),
            $this->options(),
        );
    }

    /**
     * The options that an answer stands for, for the reader.
     *
     * @param  int|list<int>|null  $answer
     * @return list<string>
     */
    public function chosen(int|array|null $answer): array
    {
        return array_values(array_map(
            fn (array $texts) => (string) new Localized($texts),
            array_intersect_key($this->options(), array_flip(Arr::wrap($answer))),
        ));
    }

    /** @return BelongsTo<ReviewForm, $this> */
    public function reviewForm(): BelongsTo
    {
        return $this->belongsTo(ReviewForm::class, 'review_form_id');
    }

    /** @return HasMany<ReviewFormResponse, $this> */
    public function responses(): HasMany
    {
        return $this->hasMany(ReviewFormResponse::class, 'review_form_element_id');
    }
}
