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
        yield 'an address' => [Field::string('url')->webAddress(), 'HTTPS://example.org:8080/a?b=c:d', 'HTTPS://example.org:8080/a?b=c:d'];
        yield 'an address without the scheme' => [Field::string('url')->webAddress(), 'example.org/a', 'example.org/a'];
        yield 'an address on this server' => [Field::string('url')->webAddress(), '/moss/about', '/moss/about'];
        yield 'an address without the scheme, but with a port' => [Field::string('url')->webAddress(), 'example.org:8080/a', 'example.org:8080/a'];
        yield 'an address for emails, as in menus of version 3' => [Field::string('url')->webAddress(), 'mailto:office@example.org', 'mailto:office@example.org'];
        yield 'a script' => [Field::string('url')->webAddress(), 'javascript:alert(1)', null];
        yield 'a script that only browsers understand' => [Field::string('url')->webAddress(), "\x01 Java\tScript\n:alert(1)", null];
        yield 'a page in an address' => [Field::string('url')->webAddress(), 'data:text/html,<script>alert(1)</script>', null];
    }

    #[DataProvider('stored')]
    public function test_what_an_old_database_has_is_read_or_nothing(Field $field, string $stored, ?string $read): void
    {
        $value = $field->fromStorage($stored);

        $this->assertSame($read, $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : ($value === null ? null : (string) $value));
    }

    public function test_the_order_of_the_calls_loses_no_rule(): void
    {
        $this->assertSame(['url' => ['sometimes', 'nullable', 'string', 'url:http,https', 'max:255']], Field::string('url')->webAddress()->rules('max:255')->validationRules(['en']));
    }
}
