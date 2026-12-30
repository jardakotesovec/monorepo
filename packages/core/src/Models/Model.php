<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Model as EloquentModel;
use Pkp\Core\Models\Concerns\HasFurtherCasts;
use Pkp\Core\Support\Localized;

/**
 * Base of all models.
 *
 * The tables predate Laravel: their keys are named after the entity and most
 * have no created_at and updated_at. `$model->id` works on every model.
 */
abstract class Model extends EloquentModel
{
    use HasFurtherCasts;

    public $timestamps = false;

    /** Input is validated in form requests, so models do not guard again. */
    protected $guarded = [];

    /**
     * Fill as a JSON merge patch does: in a localized field only the given
     * languages change, and null removes one.
     *
     * @param  array<string, mixed>  $changes  by attribute name
     */
    public function patch(array $changes): static
    {
        foreach ($changes as $name => $value) {
            $current = is_array($value) ? $this->getAttribute($name) : null;
            $this->setAttribute($name, $current instanceof Localized ? $current->with($value) : $value);
        }

        return $this;
    }

    /**
     * Whoever asks for the same row waits until the transaction is through. What was loaded before can be out of date
     * then, see refresh().
     */
    public static function lockRow(?int $id): void
    {
        static::query()->whereKey($id)->toBase()->lockForUpdate()->value(static::query()->getModel()->getKeyName());
    }

    public function getAttribute($key)
    {
        return $key === 'id' && $this->primaryKey !== 'id'
            ? $this->getKey()
            : parent::getAttribute($key);
    }
}
