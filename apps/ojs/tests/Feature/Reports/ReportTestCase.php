<?php

namespace Tests\Feature\Reports;

use Pkp\Core\Models\User;
use Tests\Feature\Site\PageTestCase;

abstract class ReportTestCase extends PageTestCase
{
    protected const string URL = '/api/v2/journals/physics/statistics/reports';

    /** @return list<list<string>> the lines of the file */
    protected function report(string $name, User $user, string $query = ''): array
    {
        $response = $this->visit(self::URL."/$name$query", $user)->assertOk();
        $content = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

        $file = fopen('php://memory', 'w+');
        fwrite($file, substr($content, 3));
        rewind($file);
        $lines = [];

        while (($line = fgetcsv($file, escape: '')) !== false) {
            $lines[] = array_map(strval(...), $line);
        }

        return $lines;
    }

    /** @return list<array<string, string>> the lines by the names of the columns */
    protected function table(string $name, User $user, string $query = ''): array
    {
        $lines = $this->report($name, $user, $query);
        $header = array_shift($lines);

        return array_map(fn (array $line) => array_combine($header, $line), $lines);
    }
}
