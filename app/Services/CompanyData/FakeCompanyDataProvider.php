<?php

namespace App\Services\CompanyData;

use App\ValueObjects\Cnpj;

/**
 * Used by tests and by local development without internet access.
 * Register known answers with `for()`, or let it return a generic company.
 */
class FakeCompanyDataProvider implements CompanyDataProvider
{
    /** @var array<string, CompanyData|null> */
    private array $answers = [];

    private bool $answerUnknown = true;

    public function for(Cnpj|string $cnpj, ?CompanyData $data): self
    {
        $key = $cnpj instanceof Cnpj ? $cnpj->value() : preg_replace('/\D/', '', $cnpj);
        $this->answers[$key] = $data;

        return $this;
    }

    /** Makes every unregistered CNPJ resolve to null (company not found). */
    public function failUnknown(): self
    {
        $this->answerUnknown = false;

        return $this;
    }

    public function findByCnpj(Cnpj $cnpj): ?CompanyData
    {
        if (array_key_exists($cnpj->value(), $this->answers)) {
            return $this->answers[$cnpj->value()];
        }

        return $this->answerUnknown
            ? new CompanyData(legalName: 'Empresa Exemplo Ltda.', tradeName: 'Exemplo')
            : null;
    }
}
