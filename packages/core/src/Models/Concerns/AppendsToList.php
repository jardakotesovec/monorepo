<?php

namespace Pkp\Core\Models\Concerns;

/** A model with a position (`seq`) in the list of its parent. Without a given position it goes to the end. */
trait AppendsToList
{
    /** Foreign key of the parent. */
    abstract protected function listKey(): string;

    public static function bootAppendsToList(): void
    {
        static::creating(function (self $model) {
            $model->seq ??= 1 + (int) static::query()->where($model->listKey(), $model->getAttribute($model->listKey()))->max('seq');
        });
    }
}
