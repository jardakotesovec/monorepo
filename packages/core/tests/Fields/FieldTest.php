<?php

namespace Pkp\Core\Tests\Fields;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Pkp\Core\Fields\Field;

final class FieldTest extends TestCase
{
    /** @return iterable<string, array{Field, string, ?string}> */
    public static function stored(): iterable
    {
        yield 'a number' => [Field::integer('limit'), '25', '25'];
        yield 'a number in words' => [Field::integer('limit'), 'twenty-five', null];
        yield 'a day' => [Field::date('day'), '2015-06-07', '2015-06-07'];
        yield 'a day of nobody' => [Field::date('day'), '0000-00-00', null];
        yield 'a word' => [Field::date('day'), 'someday', null];
        yield 'another day every day' => [Field::date('day'), 'last year', null];
    }

    #[DataProvider('stored')]
    public function test_what_an_old_database_has_is_read_or_nothing(Field $field, string $stored, ?string $read): void
    {
        $value = $field->fromStorage($stored);

        $this->assertSame($read, $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : ($value === null ? null : (string) $value));
    }
}
