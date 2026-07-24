<?php

namespace App\Services\CompanyData;

use App\ValueObjects\Cnpj;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * BrasilAPI (https://brasilapi.com.br) — free, no API key, public registry data.
 *
 * Registry data barely changes, so answers are cached for a day: fewer calls
 * to a free service we do not control, and a fast second lookup.
 */
class BrasilApiCompanyDataProvider implements CompanyDataProvider
{
    private const CACHE_TTL_SECONDS = 86400;

    private const TIMEOUT_SECONDS = 8;

    public function findByCnpj(Cnpj $cnpj): ?CompanyData
    {
        return Cache::remember(
            "company-data:cnpj:{$cnpj->value()}",
            self::CACHE_TTL_SECONDS,
            fn () => $this->fetch($cnpj),
        );
    }

    private function fetch(Cnpj $cnpj): ?CompanyData
    {
        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)
                ->get("https://brasilapi.com.br/api/cnpj/v1/{$cnpj->value()}");

            if (! $response->successful()) {
                return null;
            }

            return $this->toCompanyData($response->json());
        } catch (Throwable $e) {
            // An unreachable third party must never break the form; the user
            // can always type the data by hand.
            Log::warning('Falha ao consultar CNPJ na BrasilAPI.', [
                'cnpj' => $cnpj->value(),
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function toCompanyData(array $payload): ?CompanyData
    {
        $legalName = $payload['razao_social'] ?? null;

        if (blank($legalName)) {
            return null;
        }

        return new CompanyData(
            legalName: $legalName,
            tradeName: $payload['nome_fantasia'] ?? null,
            email: $payload['email'] ?? null,
            phone: $payload['ddd_telefone_1'] ?? null,
            zip: $payload['cep'] ?? null,
            street: $payload['logradouro'] ?? null,
            number: $payload['numero'] ?? null,
            complement: $payload['complemento'] ?? null,
            district: $payload['bairro'] ?? null,
            city: $payload['municipio'] ?? null,
            state: $payload['uf'] ?? null,
        );
    }
}
