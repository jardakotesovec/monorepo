<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A reviewer's answer to one question.
 *
 * `response_value` is a text, the number of the chosen option, or a list of
 * numbers for checkboxes. Its type is stored in `response_type`.
 *
 * @property string|int|list<int>|null $response_value
 */
final class ReviewFormResponse extends Model
{
    use HasFactory;

    protected $primaryKey = 'review_form_response_id';

    /** @return BelongsTo<ReviewAssignment, $this> */
    public function reviewAssignment(): BelongsTo
    {
        return $this->belongsTo(ReviewAssignment::class, 'review_id');
    }

    /** @return BelongsTo<ReviewFormElement, $this> */
    public function element(): BelongsTo
    {
        return $this->belongsTo(ReviewFormElement::class, 'review_form_element_id');
    }

    protected function responseValue(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value, array $attributes) => match (true) {
                $value === null => null,
                $attributes['response_type'] === 'int' => $value === '' ? null : (int) $value,
                $attributes['response_type'] === 'object' => array_map(intval(...), array_values((array) json_decode($value, true))),
                default => $value,
            },
            set: fn (string|int|array|null $value) => match (true) {
                is_array($value) => ['response_type' => 'object', 'response_value' => json_encode(array_map(intval(...), array_values($value)))],
                is_int($value) => ['response_type' => 'int', 'response_value' => (string) $value],
                default => ['response_type' => 'string', 'response_value' => $value],
            },
        )->withoutObjectCaching();
    }
}
