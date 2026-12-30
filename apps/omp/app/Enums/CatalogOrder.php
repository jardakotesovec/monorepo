<?php

namespace App\Enums;

/** By what the books of the catalog, a series or a category are sorted, and in which direction. */
enum CatalogOrder: string
{
    case TitleAsc = 'title-ASC';
    case TitleDesc = 'title-DESC';
    case PublicationDateAsc = 'datePublished-ASC';
    case PublicationDateDesc = 'datePublished-DESC';
    case SeriesPositionAsc = 'seriesPosition-ASC';
    case SeriesPositionDesc = 'seriesPosition-DESC';

    public function direction(): string
    {
        return str_ends_with($this->value, '-ASC') ? 'asc' : 'desc';
    }
}
