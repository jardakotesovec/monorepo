<?php

namespace Pkp\Core\Enums;

/** How the articles on the page of a category are sorted. */
enum CategoryOrder: string
{
    case TitleAsc = 'title-ASC';
    case TitleDesc = 'title-DESC';
    case PublicationDateAsc = 'datePublished-ASC';
    case PublicationDateDesc = 'datePublished-DESC';
}
