<?php

namespace Pkp\Core\Tests;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Testing\TestCase;

/** The tables in docs/refactor/api-changes that lead from the old API to the new one name addresses that exist: the common one, and what a press or a server has besides or not at all. */
final class OldAddressesTest extends TestCase
{
    private const array SHORT = [
        '{a}' => '{s}/reviewRounds/{reviewRound}/authorResponse',
        '{p}' => '{s}/publications/{publication}',
        '{r}' => '{s}/reviewAssignments/{reviewAssignment}',
        '{s}' => 'submissions/{submission}',
    ];

    public function test_each_new_address_exists(): void
    {
        $common = $this->rows('README.md');
        $this->assertGreaterThan(250, count($common));

        [$own, $missing] = $this->ownTables();
        $notHere = fn (string $address) => Str::startsWith(Str::after($address, ' '), $missing);

        $this->assertSame([], array_values(array_diff(array_filter($this->newAddresses($common), fn (string $address) => ! $notHere($address)), $this->known())));
        $this->assertSame([], array_values(array_diff($this->newAddresses($own), $this->known())));
    }

    /** What is said to be missing is missing, or a program would look for another way without need. */
    public function test_nothing_is_said_to_be_missing_that_is_there(): void
    {
        [, $missing] = $this->ownTables();

        $this->assertSame([], array_values(array_filter($missing, fn (string $address) => array_any(
            $this->known(),
            fn (string $known) => Str::after($known, ' ') === $address || str_starts_with(Str::after($known, ' '), "$address/"),
        ))));
    }

    /** @return array{list<string>, list<string>} the rows of the file of this application, if it has one, and the beginnings of addresses that it does not have */
    private function ownTables(): array
    {
        $file = config('pkp.app').'.md';

        if (! File::exists($this->path($file))) {
            return [[], []];
        }

        [$there, $missing] = explode("\n## Not there\n", File::get($this->path($file)));
        preg_match_all('/`([^`]+)`/', implode("\n", array_map(fn (string $row) => explode(' | ', $row, 2)[0], preg_grep('/^\| `/', explode("\n", $missing)))), $addresses);

        return [preg_grep('/^\| [^-]/', explode("\n", $there)), array_map($this->inFull(...), $addresses[1])];
    }

    /** @return list<string> */
    private function rows(string $file): array
    {
        return preg_grep('/^\| `/', file($this->path($file)));
    }

    private function path(string $file): string
    {
        return dirname(__DIR__, 3)."/docs/refactor/api-changes/$file";
    }

    /**
     * @param  array<string>  $rows  The first column is the old address, which does not have to exist
     * @return list<string>
     */
    private function newAddresses(array $rows): array
    {
        preg_match_all('/`(GET|POST|PUT|PATCH|DELETE) ([^`]+)`/', implode("\n", array_map(fn (string $row) => explode(' | ', $row, 2)[1], $rows)), $named, PREG_SET_ORDER);

        return array_values(array_unique(array_map(fn (array $address) => "$address[1] {$this->inFull($address[2])}", $named)));
    }

    /** @return list<string> */
    private function known(): array
    {
        $known = [];
        foreach (Route::getRoutes()->getRoutes() as $route) {
            foreach ($route->methods() as $method) {
                $known[] = "$method {$route->uri()}";
            }
        }

        return $known;
    }

    /** The common table is written with the words of a journal. */
    private function inFull(string $address): string
    {
        $contexts = 'api/v2/'.app(ApplicationDefinition::class)->context()->api;
        $address = str_replace(array_keys(self::SHORT), array_values(self::SHORT), $address);

        return str_starts_with($address, '/')
            ? str_replace(['api/v2/journals', '{journal}'], [$contexts, '{context}'], ltrim($address, '/'))
            : "$contexts/{context}/$address";
    }
}
