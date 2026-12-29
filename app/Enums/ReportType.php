<?php

namespace App\Enums;

/**
 * The reports available on the admin reports page.
 */
enum ReportType: string
{
    case Sales = 'sales';
    case Products = 'products';
    case CategoriesBrands = 'categories-brands';
    case Customers = 'customers';
    case Coupons = 'coupons';
    case Inventory = 'inventory';

    /**
     * Inventory shows current stock, so the date filter does not apply.
     */
    public function usesPeriod(): bool
    {
        return $this !== self::Inventory;
    }
}
