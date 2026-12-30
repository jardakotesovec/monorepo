<?php

namespace Pkp\Core\Oai;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as Contexts;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Tombstone;
use Pkp\Core\Support\Localized;

/** Every context is a set, and every section of it a set within that one, e.g. "moss:ART". An application can have others, see OaiNames. */
final class OaiSets
{
    public static function of(Context $context, ?Section $section = null): string
    {
        return $section === null ? $context->path : "$context->path:".(self::sectionPart($section, $context) ?: "section-$section->id");
    }

    /** What the set is called. */
    public static function nameOf(Context|Section $source, Context $context): string
    {
        return (string) ($source instanceof Context ? $source->name : $source->name())->best($context->primary_locale);
    }

    /**
     * Of every context that is online, also if it is not harvested, and of sections that are gone, as long as there are deleted records of theirs.
     *
     * @param  Context|null  $only  the address asked is the one of this context
     * @param  array<string, string>  $others  see OaiNames
     * @return Collection<string, string> names by set
     */
    public static function all(?Context $only, array $others): Collection
    {
        $contexts = $only ? $only->newCollection([$only]) : self::contexts();
        $contexts->load(['sections' => fn (Relation $sections) => $sections->orderBy('seq')->orderBy(Section::keyName())]);
        $sets = collect($contexts->isEmpty() ? [] : $others);

        foreach ($contexts as $context) {
            $sets[self::of($context)] = self::nameOf($context, $context);

            foreach ($context->sections as $section) {
                $sets[self::of($context, $section)] ??= self::nameOf($section, $context);
            }
        }

        Tombstone::query()
            ->when($only, fn (Builder $tombstones) => $tombstones->inSet($only))
            ->toBase()->groupBy('set_spec')->selectRaw('set_spec, min(set_name) as name')->orderBy('set_spec')->get()
            ->each(fn (object $set) => $sets[$set->set_spec] ??= $set->name);

        return $sets;
    }

    /** @return Contexts<int, Context> that are online */
    public static function contexts(): Contexts
    {
        return Context::query()->where('enabled', 1)->orderBy('seq')->orderBy(new Context()->getKeyName())->get();
    }

    /**
     * @param  Builder<covariant Model>  $items  joined with publications and submissions
     * @param  Contexts<int, Context>  $contexts
     */
    public static function limit(Builder $items, string $set, Contexts $contexts): void
    {
        $path = explode(':', $set)[0];
        $context = $contexts->first(fn (Context $context) => $context->path === $path);

        if ($context === null) {
            $items->whereRaw('1 = 0');
        } elseif ($set === $path) {
            $items->where('submissions.context_id', $context->id);
        } else {
            // Sections can have the same abbreviation.
            $items->whereIn('publications.'.Section::keyName(), Section::query()->whereBelongsTo($context, 'context')->get()
                ->filter(fn (Section $section) => self::of($context, $section) === $set)->modelKeys());
        }
    }

    /** What an address can hold without being encoded. Sections that have no abbreviation have a path. */
    private static function sectionPart(Section $section, Context $context): string
    {
        if (Section::field('abbreviation') === null) {
            return (string) $section->getAttribute('path');
        }

        // "0" is what sections without an abbreviation have from old versions.
        $abbreviation = new Localized(array_filter($section->getAttribute('abbreviation')->all()))->best($context->primary_locale);

        return (string) preg_replace('/[^A-Za-z0-9\-_.!~*\'()]/', '', Str::ascii((string) $abbreviation));
    }
}
