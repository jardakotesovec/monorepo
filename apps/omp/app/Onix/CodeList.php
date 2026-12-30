<?php

namespace App\Onix;

/** The lists of ONIX that this application offers, by their numbers. `php artisan omp:onix:import` brings the names of the codes. */
enum CodeList: int
{
    case ProductCompositions = 2;
    case IdentificationCodeTypes = 5;
    case Audiences = 28;
    case AudienceRangeQualifiers = 30;
    case PublisherCodeTypes = 44;
    case SalesRightsTypes = 46;
    case Regions = 49;
    case MeasureUnits = 50;
    case DateFormats = 55;
    case PriceTypes = 58;
    case TaxRates = 62;
    case ProductAvailabilities = 65;
    case ReturnIndicators = 66;
    case AgentRoles = 69;
    case Languages = 74;
    case AudienceRanges = 77;
    case Countries = 91;
    case RepresentativeIdTypes = 92;
    case SupplierRoles = 93;
    case Currencies = 96;
    case TechnicalProtections = 144;
    case ProductForms = 150;
    case DateRoles = 163;
    case TaxTypes = 171;
    case ProductFormDetails = 175;
}
