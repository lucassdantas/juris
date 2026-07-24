<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Models\Person;
use App\Services\CompanyData\CompanyDataProvider;
use App\ValueObjects\Cnpj;
use App\ValueObjects\DocumentFactory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Fills the "new company" form from the public registry ("Preencher pela
 * Receita" in the design). Rate limited: it proxies a free third party.
 */
class CompanyLookupController extends Controller
{
    public function __invoke(Request $request, CompanyDataProvider $provider): JsonResponse
    {
        $this->authorize('create', Person::class);

        $document = DocumentFactory::tryFromString($request->string('cnpj')->value());

        if (! $document instanceof Cnpj) {
            return response()->json(['message' => 'Informe um CNPJ válido.'], 422);
        }

        $company = $provider->findByCnpj($document);

        if (! $company) {
            return response()->json(['message' => 'CNPJ não encontrado na base pública.'], 404);
        }

        return response()->json(['data' => $company->toArray()]);
    }
}
