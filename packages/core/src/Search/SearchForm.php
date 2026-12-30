<?php

namespace Pkp\Core\Search;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Pkp\Core\Models\Context;

/**
 * What a reader entered in the search, as it is in the address of the page.
 *
 * Addresses come from outside: from other sites, search engines and forms of
 * earlier versions. What makes no sense is left out, it is no error.
 */
final readonly class SearchForm
{
    /** Without a field in the form. Links and other programs use them. */
    public const array TEXTS = ['title', 'abstract', 'body'];

    public const array LISTS = ['keywords', 'subjects', 'funders', 'reviewers'];

    private const array SORTS = ['relevance', 'publicationDate', '-publicationDate', 'title', '-title'];

    private const int MAX_LENGTH = 500;

    private const int MAX_NAMES = 20;

    private const int MAX_IDS = 50;

    /**
     * @param  array{year: int|null, month: int|null, day: int|null}  $from
     * @param  array{year: int|null, month: int|null, day: int|null}  $to
     * @param  list<int>  $sectionIds
     * @param  list<int>  $categoryIds
     * @param  array<string, string>  $texts  by name, see TEXTS
     * @param  array<string, list<string>>  $lists  by name, see LISTS
     * @param  string|null  $sort  null if the reader did not choose
     */
    private function __construct(
        public string $text,
        public string $author,
        public array $from,
        public array $to,
        public ?int $contextId,
        public array $sectionIds,
        public array $categoryIds,
        public array $texts,
        public array $lists,
        public ?string $sort,
    ) {}

    public static function of(Request $request): self
    {
        $given = $request->query();

        return new self(
            text: self::text($given['query'] ?? null),
            author: self::text($given['author'] ?? $given['authors'] ?? null),
            from: self::date($given, 'dateFrom'),
            to: self::date($given, 'dateTo'),
            contextId: self::ids($given['searchContext'] ?? null)[0] ?? null,
            sectionIds: self::ids($given['sectionIds'] ?? null),
            categoryIds: self::ids($given['categoryIds'] ?? null),
            texts: array_filter(array_map(fn (string $name) => self::text($given[$name] ?? null), array_combine(self::TEXTS, self::TEXTS)), filled(...)),
            lists: array_filter(array_map(fn (string $name) => self::texts($given[$name] ?? null), array_combine(self::LISTS, self::LISTS))),
            sort: self::sort($given),
        );
    }

    /**
     * Without sections and categories that are not there (any more): the form could not show them.
     *
     * @param  list<int>  $sectionIds
     * @param  list<int>  $categoryIds
     */
    public function limitedTo(array $sectionIds, array $categoryIds): self
    {
        return new self(...[
            ...get_object_vars($this),
            'sectionIds' => array_values(array_intersect($this->sectionIds, $sectionIds)),
            'categoryIds' => array_values(array_intersect($this->categoryIds, $categoryIds)),
        ]);
    }

    /** Nothing to look for: the page only shows the form. A choice of context or order alone is no search. */
    public function isEmpty(): bool
    {
        return array_diff_key($this->parameters(), ['searchContext' => true, 'sort' => true]) === [];
    }

    public function toQuery(?Context $context): SearchQuery
    {
        return new SearchQuery(
            context: $context,
            text: $this->text ?: null,
            title: $this->texts['title'] ?? null,
            abstract: $this->texts['abstract'] ?? null,
            body: $this->texts['body'] ?? null,
            author: $this->author ?: null,
            sectionIds: $this->sectionIds,
            categoryIds: $this->categoryIds,
            keywords: $this->lists['keywords'] ?? [],
            subjects: $this->lists['subjects'] ?? [],
            funders: $this->lists['funders'] ?? [],
            reviewers: $this->lists['reviewers'] ?? [],
            from: $this->firstDay(),
            to: $this->lastDay(),
            sort: $this->sort ?? 'relevance',
        );
    }

    /**
     * The same search as the query of an address, without what is empty.
     *
     * @return array<string, mixed>
     */
    public function parameters(): array
    {
        return array_filter([
            'query' => $this->text,
            'author' => $this->author,
            ...Arr::mapWithKeys($this->from, fn (?int $value, string $part) => ['dateFrom'.ucfirst($part) => $value]),
            ...Arr::mapWithKeys($this->to, fn (?int $value, string $part) => ['dateTo'.ucfirst($part) => $value]),
            'searchContext' => $this->contextId,
            'sectionIds' => $this->sectionIds,
            'categoryIds' => $this->categoryIds,
            ...$this->texts,
            ...$this->lists,
            'sort' => $this->sort,
        ], fn (mixed $value) => $value !== null && $value !== '' && $value !== []);
    }

    /** A year alone begins with its first day, a month too. */
    private function firstDay(): ?CarbonImmutable
    {
        return $this->from['year'] === null ? null : CarbonImmutable::create($this->from['year'], $this->from['month'] ?? 1, $this->from['day'] ?? 1);
    }

    /** A year alone ends with its last day, a month too. */
    private function lastDay(): ?CarbonImmutable
    {
        if ($this->to['year'] === null) {
            return null;
        }

        $month = CarbonImmutable::create($this->to['year'], $this->to['month'] ?? 12);

        return $month->setDay($this->to['day'] ?? $month->daysInMonth);
    }

    /**
     * From three fields, or from one like 2025-01-31.
     *
     * @param  array<string, mixed>  $given
     * @return array{year: int|null, month: int|null, day: int|null} a month only with its year, a day only with its month
     */
    private static function date(array $given, string $name): array
    {
        $whole = is_string($given[$name] ?? null) ? explode('-', substr($given[$name], 0, 10)) : [];
        $part = fn (string $part, int $index, int $min, int $max) => filter_var(
            ltrim(self::text($given[$name.$part] ?? $whole[$index] ?? null), '0'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => $min, 'max_range' => $max, 'default' => null]],
        );
        $year = $part('Year', 0, 1000, 9999);
        $month = $year === null ? null : $part('Month', 1, 1, 12);
        $day = $month === null ? null : $part('Day', 2, 1, 31);

        return [
            'year' => $year,
            'month' => $month,
            // The form offers 31 days for every month.
            'day' => $day === null ? null : min($day, CarbonImmutable::create($year, $month)->daysInMonth),
        ];
    }

    /** @param array<string, mixed> $given */
    private static function sort(array $given): ?string
    {
        $sort = self::text($given['sort'] ?? null);

        // As it was before: a name and a direction, by default the last first.
        if ($sort === '' && ($by = self::text($given['orderBy'] ?? null)) !== '') {
            $by = $by === 'datePublished' ? 'publicationDate' : $by;
            $sort = $by === 'relevance' || ($given['orderDir'] ?? null) === 'asc' ? $by : "-$by";
        }

        return in_array($sort, self::SORTS, true) ? $sort : null;
    }

    private static function text(mixed $value): string
    {
        $value = is_scalar($value) ? (string) $value : '';

        return mb_check_encoding($value, 'UTF-8') ? mb_substr(trim(str_replace("\0", '', $value)), 0, self::MAX_LENGTH) : '';
    }

    /** @return list<string> */
    private static function texts(mixed $values, int $most = self::MAX_NAMES): array
    {
        return array_values(array_unique(array_filter(array_map(self::text(...), array_slice(Arr::wrap($values), 0, $most)), filled(...))));
    }

    /** @return list<int> */
    private static function ids(mixed $values): array
    {
        return array_map(intval(...), array_values(array_filter(self::texts($values, self::MAX_IDS), fn (string $value) => preg_match('/^[1-9][0-9]{0,8}$/D', $value) === 1)));
    }
}
