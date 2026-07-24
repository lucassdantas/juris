<?php

namespace App\Services\CompanyData;

use App\ValueObjects\Cnpj;

/**
 * Port for looking up public company registry data by CNPJ.
 * Implementations live beside this file; bound in AppServiceProvider.
 */
interface CompanyDataProvider
{
    /**
     * Returns null when the company is unknown or the provider is unreachable —
     * filling the form automatically is a convenience, never a hard dependency.
     */
    public function findByCnpj(Cnpj $cnpj): ?CompanyData;
}
