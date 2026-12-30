<?php

namespace Pkp\Core\Fields;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Keeps a field in other tables than the settings table of the model.
 *
 * For the rest of the application it is a field like any other: it is read,
 * assigned, validated, patched, replicated and saved in the same way. Only the
 * relation it is read from has to be loaded for a list of models.
 *
 * @template TRow of Model
 */
interface FieldStore
{
    /** The relation of the model that has the rows of the field. */
    public function relation(): string;

    /** @param Collection<int, TRow> $rows of the relation */
    public function read(Collection $rows): mixed;

    /** Bring any accepted input into the form that read() gives. */
    public function normalize(mixed $value): mixed;

    /** Write a normalized value. Rows that are the same stay as they are. */
    public function write(Model $model, mixed $value): void;
}
