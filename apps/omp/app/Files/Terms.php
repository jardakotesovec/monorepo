<?php

namespace App\Files;

use App\Enums\SalesType;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Payments\Price;

/**
 * On which terms readers get a file of a publication format, stored in two columns of submission_files. The price alone
 * decides: without one the file cannot be had, for 0 it is free. Who gets a file that costs something says FileAccess.
 */
final class Terms
{
    private const string FREE = '0';

    public static function of(SubmissionFile $file): SalesType
    {
        return match (true) {
            self::isOpen($file) => SalesType::OpenAccess,
            self::price($file) !== null => SalesType::DirectSales,
            default => SalesType::NotAvailable,
        };
    }

    public static function isOpen(SubmissionFile $file): bool
    {
        return $file->direct_sales_price === self::FREE;
    }

    /** What it costs, e.g. "9.90". Null if it is not for sale. Version 3 also took "1,500.00" and "9,90". */
    public static function price(SubmissionFile $file): ?string
    {
        $price = str_replace(',', '', (string) preg_replace('/[.,](\d{2})$/', '.$1', (string) $file->direct_sales_price));

        return is_numeric($price) && (float) $price > 0 ? number_format((float) $price, 2, '.', '') : null;
    }

    /** @param string|null $price of a file for sale, any number. It is stored with its cents */
    public static function set(SubmissionFile $file, SalesType $type, ?string $price = null): void
    {
        $file->update(['sales_type' => $type->value, 'direct_sales_price' => match ($type) {
            SalesType::OpenAccess => self::FREE,
            SalesType::DirectSales => new Price((string) $price, null)->amount,
            SalesType::NotAvailable => null,
        }]);
    }
}
