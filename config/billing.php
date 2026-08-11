<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cobrança ligada
    |--------------------------------------------------------------------------
    |
    | Com false, nenhum workspace é travado por trial vencido ou pagamento
    | atrasado — comportamento idêntico ao de antes da Fase 7. Ligar só depois
    | de validar o fluxo completo (assinar, webhook, cancelar) em sandbox.
    | Ver docs/testes/como-validar.md, seção Fase 7.
    |
    */

    'enabled' => env('BILLING_ENABLED', false),

    'trial_days' => (int) env('BILLING_TRIAL_DAYS', 14),

    /*
    |--------------------------------------------------------------------------
    | Preços (sempre centavos — CLAUDE.md regra 2)
    |--------------------------------------------------------------------------
    |
    | Individual é um preço fixo de 1 assento (não escala — ver
    | WorkspacePlan::maxSeats()). Escritório cobra por assento.
    |
    */

    'prices' => [
        'individual_cents' => (int) env('BILLING_INDIVIDUAL_PRICE_CENTS', 8_900),
        'office_seat_cents' => (int) env('BILLING_OFFICE_SEAT_PRICE_CENTS', 14_900),
    ],

    /*
    |--------------------------------------------------------------------------
    | Asaas
    |--------------------------------------------------------------------------
    |
    | Sem api_key, AppServiceProvider liga o FakePaymentGateway (double em
    | memória) — mesmo comportamento do CompanyDataProvider para quem não tem
    | credencial local. webhook_token é o valor esperado no header
    | `asaas-access-token` de cada chamada ao endpoint de webhook.
    |
    */

    'asaas' => [
        'api_key' => env('ASAAS_API_KEY'),
        'base_url' => env('ASAAS_BASE_URL', 'https://sandbox.asaas.com/api/v3'),
        'webhook_token' => env('ASAAS_WEBHOOK_TOKEN'),
    ],

];
