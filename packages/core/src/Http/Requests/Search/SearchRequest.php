<?php

namespace Pkp\Core\Http\Requests\Search;

use Carbon\CarbonImmutable;
use Pkp\Core\Http\Requests\ListRequest;
use Pkp\Core\Models\Context;
use Pkp\Core\Search\SearchQuery;

final class SearchRequest extends ListRequest
{
    private const array TEXTS = ['query', 'title', 'abstract', 'body', 'author'];

    public function rules(): array
    {
        $text = ['nullable', 'string', 'max:255'];
        $ids = ['array', 'list', 'max:50'];
        $names = ['array', 'list', 'max:20'];

        return [
            ...parent::rules(),
            ...array_fill_keys(self::TEXTS, $text),
            'sectionIds' => $ids,
            'sectionIds.*' => ['integer'],
            'categoryIds' => $ids,
            'categoryIds.*' => ['integer'],
            'keywords' => $names,
            'subjects' => $names,
            'funders' => $names,
            'reviewers' => $names,
            ...array_fill_keys(['keywords.*', 'subjects.*', 'funders.*', 'reviewers.*'], ['string', 'max:255']),
            'publishedFrom' => ['nullable', 'date_format:Y-m-d'],
            'publishedUntil' => ['nullable', 'date_format:Y-m-d'],
            'sort' => ['in:relevance,publicationDate,-publicationDate,title,-title'],
        ];
    }

    public function toQuery(?Context $context): SearchQuery
    {
        $day = fn (string $name) => $this->filled($name) ? CarbonImmutable::parse($this->validated($name)) : null;

        return new SearchQuery(
            context: $context,
            text: $this->validated('query'),
            title: $this->validated('title'),
            abstract: $this->validated('abstract'),
            body: $this->validated('body'),
            author: $this->validated('author'),
            sectionIds: $this->validated('sectionIds', []),
            categoryIds: $this->validated('categoryIds', []),
            keywords: $this->validated('keywords', []),
            subjects: $this->validated('subjects', []),
            funders: $this->validated('funders', []),
            reviewers: $this->validated('reviewers', []),
            from: $day('publishedFrom'),
            to: $day('publishedUntil'),
            sort: $this->validated('sort', 'relevance'),
        );
    }
}
