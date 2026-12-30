<?php

namespace App\Enums;

/** The terms on which readers get a file of a publication format, see Terms. */
enum SalesType: string
{
    case OpenAccess = 'openAccess';
    case DirectSales = 'directSales';
    case NotAvailable = 'notAvailable';
}
