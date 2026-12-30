<?php

namespace Pkp\Core\Publications;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Pkp\Core\Models\RorOrganization;

/** The local copy of https://ror.org: single organisations when somebody names one, all of them with UpdateRorOrganizations. */
final readonly class RorRegistry
{
    /** Only the id comes from the user, everything else from the registry. Null if there is no such organisation, or the registry does not answer. */
    public function get(string $ror): ?RorOrganization
    {
        return RorOrganization::query()->firstWhere('ror', $ror) ?? $this->fetch($ror);
    }

    private function fetch(string $ror): ?RorOrganization
    {
        try {
            $response = Http::timeout(10)->acceptJson()->get('https://api.ror.org/v2/organizations/'.basename($ror));
        } catch (ConnectionException) {
            return null;
        }

        $record = $response->successful() ? $response->json() : null;

        if (! is_array($record) || ($record['id'] ?? null) !== $ror) {
            return null;
        }

        $this->save([$record]);

        return RorOrganization::query()->firstWhere('ror', $ror);
    }

    /**
     * Adds organisations and brings those that are there up to date.
     *
     * @param  list<array<string, mixed>>  $records  of version 2 of their schema
     * @return int how many of them can be used
     */
    public function save(array $records): int
    {
        $organizations = array_column(array_filter(array_map($this->describe(...), $records)), null, 'ror');

        if ($organizations === []) {
            return 0;
        }

        DB::transaction(function () use ($organizations) {
            DB::table('rors')->upsert(
                array_values(array_map(fn (array $organization) => Arr::except($organization, 'names'), $organizations)),
                ['ror'],
                ['display_locale', 'is_active', 'search_phrase'],
            );
            $ids = DB::table('rors')->whereIn('ror', array_keys($organizations))->pluck('ror_id', 'ror');
            $rows = [];

            foreach ($organizations as $ror => $organization) {
                foreach ($organization['names'] as $locale => $name) {
                    $rows[] = ['ror_id' => $ids[$ror], 'locale' => $locale, 'setting_name' => 'name', 'setting_value' => $name];
                }
            }

            // Also names in languages that it does not have any more.
            DB::table('ror_settings')->whereIn('ror_id', $ids->values())->where('setting_name', 'name')->delete();

            foreach (array_chunk($rows, 1000) as $chunk) {
                DB::table('ror_settings')->insert($chunk);
            }
        });

        return count($organizations);
    }

    /**
     * @param  array<string, mixed>  $record
     * @return array{ror: string, display_locale: string, is_active: int, search_phrase: string, names: array<string, string>}|null
     */
    private function describe(array $record): ?array
    {
        $ror = $record['id'] ?? null;
        $names = array_filter($record['names'] ?? [], fn ($name) => is_string($name['value'] ?? null));
        $isA = fn (string $type) => fn (array $name) => in_array($type, $name['types'] ?? [], true);
        $displayed = Arr::first($names, $isA('ror_display')) ?? Arr::first($names, $isA('label')) ?? Arr::first($names);

        if ($displayed === null || ! is_string($ror) || ! str_starts_with($ror, 'https://ror.org/')) {
            return null;
        }

        $labels = array_filter($names, $isA('label'));
        $locale = fn (array $name) => mb_substr($name['lang'] ?? 'no_lang_code', 0, 28);

        return [
            'ror' => $ror,
            'display_locale' => $locale($displayed),
            'is_active' => (int) (($record['status'] ?? null) === 'active'),
            'search_phrase' => implode(' ', array_unique([$ror, $displayed['value'], ...array_column($labels, 'value')])),
            'names' => [
                // The first one in each language.
                ...Arr::mapWithKeys(array_reverse($labels), fn (array $name) => [$locale($name) => $name['value']]),
                $locale($displayed) => $displayed['value'],
            ],
        ];
    }
}
