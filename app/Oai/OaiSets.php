<?php

namespace App\Oai;

use App\Models\Journal;
use App\Models\Section;
use App\Models\Tombstone;
use App\Support\Localized;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Every journal is a set, and every section of it a set within that one, e.g. "journal:ART". See also DriverSet. */
final class OaiSets
{
    public static function of(Journal $journal, ?Section $section = null): string
    {
        if ($section === null) {
            return $journal->path;
        }

        // "0" is what sections without an abbreviation have from old versions.
        $abbreviation = new Localized(array_filter($section->abbreviation->all()))->best($journal->primary_locale);
        // What an address can hold without being encoded.
        $name = preg_replace('/[^A-Za-z0-9\-_.!~*\'()]/', '', Str::ascii((string) $abbreviation));

        return "$journal->path:".($name ?: "section-$section->id");
    }

    /** What the set is called. */
    public static function nameOf(Journal|Section $source, Journal $journal): string
    {
        return (string) ($source instanceof Journal ? $source->name : $source->title)->best($journal->primary_locale);
    }

    /**
     * Of every journal that is online, also if it is not harvested, and of sections that are gone, as long as there are deleted articles of theirs.
     *
     * @param  Journal|null  $only  the address asked is the one of this journal
     * @return Collection<string, string> names by set
     */
    public static function all(?Journal $only): Collection
    {
        $journals = $only ? $only->newCollection([$only]) : Journal::query()->where('enabled', 1)->orderBy('seq')->orderBy('journal_id')->get();
        $sections = Section::query()->whereIn('journal_id', $journals->modelKeys())->orderBy('seq')->orderBy('section_id')->get()->groupBy('journal_id');
        $sets = collect($journals->isEmpty() ? [] : [DriverSet::SET => DriverSet::NAME]);

        foreach ($journals as $journal) {
            $sets[self::of($journal)] = self::nameOf($journal, $journal);

            foreach ($sections[$journal->id] ?? [] as $section) {
                $sets[self::of($journal, $section)] ??= self::nameOf($section, $journal);
            }
        }

        Tombstone::query()
            ->when($only, fn ($tombstones) => $tombstones->inSet($only))
            ->toBase()->groupBy('set_spec')->selectRaw('set_spec, min(set_name) as name')->orderBy('set_spec')->get()
            ->each(fn (object $set) => $sets[$set->set_spec] ??= $set->name);

        return $sets;
    }
}
