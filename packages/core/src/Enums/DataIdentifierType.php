<?php

namespace Pkp\Core\Enums;

/** The system that a dataset's identifier belongs to. */
enum DataIdentifierType: string
{
    case Doi = 'DOI';
    case Accession = 'Accession';
    case Purl = 'PURL';
    case Ark = 'ARK';
    case Uri = 'URI';
    case Arxiv = 'ARXIV';
    case Ecli = 'ECLI';
    case Handle = 'Handle';
    case Issn = 'ISSN';
    case Isbn = 'ISBN';
    case Pmid = 'PMID';
    case Pmcid = 'PMCID';
    case Uuid = 'UUID';
}
