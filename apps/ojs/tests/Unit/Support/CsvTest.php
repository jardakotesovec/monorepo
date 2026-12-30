<?php

namespace Tests\Unit\Support;

use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Support\Csv;
use Tests\TestCase;

final class CsvTest extends TestCase
{
    #[DataProvider('texts')]
    public function test_a_text_never_becomes_a_formula(string $text, string $expected): void
    {
        ob_start();
        Csv::stream('test', [[$text]])->sendContent();
        $this->assertSame("\xEF\xBB\xBF$expected\n", ob_get_clean());
    }

    /** @return iterable<string, array{string, string}> */
    public static function texts(): iterable
    {
        yield 'plain' => ['Salt', 'Salt'];
        yield 'later in the text' => ['a=1', 'a=1'];
        yield 'equals' => ['=1+1', "'=1+1"];
        yield 'plus' => ['+1', "'+1"];
        yield 'minus' => ['-1', "'-1"];
        yield 'at' => ['@SUM(A1)', "'@SUM(A1)"];
        yield 'tab' => ["\t=1", "\"'\t'=1\""];
        yield 'new line' => ["\n=1", "\"'\n'=1\""];
        yield 'wide sign' => ['＝1+1', "'＝1+1"];
        yield 'broken characters' => ["=1\xff", "'=1\xff"];
        yield 'after what separates cells in many countries' => ['Salt;=1+1;Water', "Salt;'=1+1;Water"];
        yield 'after it and a quote' => ['Salt;"@SUM(A1)', '"Salt;""\'@SUM(A1)"'];
        yield 'in another line' => ["Salt\n--1+1", "\"Salt\n'--1+1\""];
        yield 'a list' => ["Salt:\n- one\n- two; three -4", "\"Salt:\n- one\n- two; three -4\""];
        yield 'quotes' => ['=HYPERLINK("a","b")', "\"'=HYPERLINK(\"\"a\"\",\"\"b\"\")\""];
    }

    public function test_numbers_stay_numbers(): void
    {
        ob_start();
        Csv::stream('test', [[-5, 1.5, null, true]])->sendContent();
        $this->assertSame("\xEF\xBB\xBF-5,1.5,,1\n", ob_get_clean());
    }

    public function test_a_long_table_is_written_to_its_end(): void
    {
        set_time_limit(600);
        Csv::text([['Salt']]);
        $this->assertSame('0', ini_get('max_execution_time'));
    }
}
