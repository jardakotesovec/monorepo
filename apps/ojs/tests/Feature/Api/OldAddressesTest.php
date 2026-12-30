<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** The table that leads from the old API to the new one names addresses that exist. */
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
        $known = [];
        foreach (Route::getRoutes()->getRoutes() as $route) {
            foreach ($route->methods() as $method) {
                $known["$method {$route->uri()}"] = true;
            }
        }

        $rows = preg_grep('/^\| `/', file(base_path('../../docs/refactor/api-changes/README.md')));
        $this->assertGreaterThan(250, count($rows));

        // The first column is the old address, which does not have to exist.
        preg_match_all('/`(GET|POST|PUT|PATCH|DELETE) ([^`]+)`/', implode("\n", array_map(fn (string $row) => explode(' | ', $row, 2)[1], $rows)), $named, PREG_SET_ORDER);
        $missing = array_filter(
            array_map(fn (array $address) => "$address[1] {$this->inFull($address[2])}", $named),
            fn (string $address) => ! isset($known[$address]),
        );

        $this->assertSame([], array_values(array_unique($missing)));
    }

    private function inFull(string $address): string
    {
        $address = str_replace(array_keys(self::SHORT), array_values(self::SHORT), $address);

        $address = str_replace('{journal}', '{context}', $address);

        return str_starts_with($address, '/') ? ltrim($address, '/') : "api/v2/journals/{context}/$address";
    }
}
