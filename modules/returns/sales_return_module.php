<?php
/**
 * Sales Return module routing.
 *
 * The module now has one canonical all-in-one page. The no-op navigation
 * function remains as a compatibility shim for old bookmarked detail pages;
 * it deliberately renders no tabs.
 */
declare(strict_types=1);

const AME_SALES_RETURN_MODULE_REV = '10.98.980';

function ame_sales_return_hub_url(): string
{
    return '/modules/returns/v2/dashboard.php';
}

function ame_sales_return_include_nav(?string $activeId = null): void
{
    // Intentionally empty: the unified dashboard contains every module option.
}
