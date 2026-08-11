# Fase 7 — Billing do SaaS (assinaturas) (plano detalhado)

Plano executado desta fase e as decisões tomadas, com o porquê. O que ficou construído está documentado em [modulos/billing.md](../../modulos/billing.md).

## Objetivo

Cobrança recorrente real via Asaas (Pix, boleto, cartão) atrás da interface `PaymentGateway`, planos Individual (1 assento, R$89) e Escritório (R$149/assento), trial de 14 dias, webhooks idempotentes, tela "Plano e cobrança". Período gratuito para os advogados-piloto via `is_founding_partner`. Pronto quando cobrança recorrente real funciona em sandbox e produção.

`workspaces.plan`, `trial_ends_at` e `is_founding_partner` existem desde a Fase 0, sem uso até agora — esta fase é o que finalmente os ativa.

## Decisões

### 1. Assentos: sincroniza a assinatura, sem prorateio
Convite/reativação recalcula `subscription.seats` (`SeatCounter`) e, quando já existe uma assinatura de verdade no gateway, sincroniza o valor na hora — mas o Asaas não faz prorateio de assinatura de forma confiável, então a diferença só é cobrada no próximo ciclo. O único limite rígido é o plano **Individual** (1 assento, por definição — mais gente com login precisa virar Escritório); Escritório não tem teto, só aumenta o valor a partir do próximo ciclo.

### 2. Trial vencido e inadimplência recebem o mesmo tratamento
Um único conceito — `WorkspaceBillingStatus::locksWrite()` — cobre os dois casos: leitura sempre liberada (nunca tranca um advogado fora de um prazo fatal), escrita travada até resolver em "Plano e cobrança". Sem período de graça extra: o próprio trial de 14 dias já é a folga.

### 3. Trial de 14 dias, piloto gratuito por comando artisan
`RegisterUser` grava `trial_ends_at = now()->addDays(14)` na criação do workspace. Sem painel admin ainda (Fase 8), conceder `is_founding_partner` é `php artisan workspace:grant-founding-partner {workspace}` — cobre a necessidade agora sem esperar a fase seguinte.

### 4. Tudo atrás de `BILLING_ENABLED`
Flag de config (`config('billing.enabled')`, env `BILLING_ENABLED`, default `false`). Desligada, nenhum workspace é travado — comportamento idêntico ao de antes desta fase. Liga-se manualmente depois de validar o fluxo completo (assinar, webhook, cancelar) em sandbox; produção só liga depois dessa validação.

### 5. Estado de cobrança é derivado, nunca gravado
Mesmo raciocínio do semáforo de prazo (ADR 001), `PaymentStatusCalculator` e `TeamMemberStatusCalculator`: `WorkspaceBillingStatusCalculator` deriva `WorkspaceBillingStatus` a partir de `is_founding_partner`, `trial_ends_at`, `subscription.canceled_at` e o status do último `SubscriptionPayment` — nunca uma coluna própria que dessincronizaria do fato assim que um webhook chegasse.

### 6. Checkout hospedado, não captura de cartão
`billingType: UNDEFINED` na criação da assinatura Asaas — o gateway devolve um link de checkout onde o próprio cliente escolhe Pix, boleto ou cartão. O sistema nunca recebe nem armazena dado de cartão. Ver [ADR 010](../../decisoes/010-checkout-hospedado-asaas.md).

## Entregue

- **Domínio:** enums `SubscriptionPaymentStatus` e `WorkspaceBillingStatus` (com `label()`/`locksWrite()`); `WorkspaceBillingStatusCalculator` (puro); `SeatCounter`; `SeatLimitGuard`; `SubscriptionPricing`. `WorkspacePlan` ganha `maxSeats()`.
- **Dados:** migrations `subscriptions`, `subscription_payments`, `billing_webhook_events`; models `Subscription`, `SubscriptionPayment`, `BillingWebhookEvent`; `Workspace` ganha `subscription()` e `billingStatus()`.
- **Port & adapter:** `App\Services\Asaas\PaymentGateway` (interface), `AsaasGateway` (real, checkout hospedado `billingType: UNDEFINED` — ADR 010), `FakePaymentGateway` (double); bind condicional em `AppServiceProvider`.
- **Aplicação:** Actions `SyncSubscriptionSeats`, `StartSubscriptionCheckout`, `ChangeSubscriptionPlan`, `CancelSubscription` (`app/Actions/Billing/`); job `SyncSubscriptionSeatsWithGateway` (queued, `afterCommit`); `SubscriptionPolicy`; middleware `EnsureWorkspaceBillingIsCurrent`; comando `workspace:grant-founding-partner`. `InviteTeamMember`/`ReactivateTeamMember`/`DeactivateTeamMember` (Fase 6) passam a sincronizar assentos.
- **HTTP:** `BillingController` (show, subscribe, changePlan, cancel), `AsaasWebhookController` (rota pública, autenticada por header, isenta de CSRF); `SubscribeRequest`/`ChangePlanRequest`; `SubscriptionPaymentResource`.
- **Front:** página `billing/index`, `BillingStatusBadge`, tipos `types/billing.ts`, item "Plano e cobrança" na navegação.
- **Cenário:** `DemoSeeder` assina o workspace de demonstração (plano Escritório, 4 assentos, um pagamento confirmado) pelo caminho real (`StartSubscriptionCheckout`).
- **Testes:** 75 testes novos (551 PHP no total, 62 Vitest) — calculador de status, `SeatCounter`, `FakePaymentGateway`, limite de assentos (unit + via rota HTTP), a trava de escrita em todas as combinações, sincronização de assentos, checkout (criar/reaproveitar/limite/autorização/trocar/cancelar), webhook (token, idempotência, assinatura desconhecida, atraso trava, isolamento), a página, o comando artisan.

## Achados durante a implementação

- **Checkout hospedado precisa de dois tipos de resposta:** `Inertia::location()` responde 409 (com `X-Inertia-Location`) só quando o request tem o header `X-Inertia` — um clique real do frontend. Sem esse header (POST comum), é um 302 de verdade. O controller devolve `Symfony\Component\HttpFoundation\Response` para cobrir os dois casos; os testes exercitam ambos.
- **Bug de teste, não de produção:** dentro de um mesmo método de teste, `actingAs()` reaproveita o mesmo objeto `User` do PHP entre chamadas HTTP simuladas — ao contrário de requests reais, que nunca compartilham processo. Uma relação Eloquent (`$workspace->subscription`) carregada como `null` antes de um registro existir fica em cache stale nas chamadas seguintes do mesmo teste, mascarando (ou simulando) bugs que não existem em produção. Os testes que encadeiam duas requisições HTTP reautenticam com `$admin->fresh()` entre elas.
- **Correção de CI descoberta no caminho:** `resources/js/pages` está versionado em minúsculo desde a Fase 0, mas o pacote `inertiajs/inertia-laravel` usa por padrão `resources/js/Pages` (maiúsculo) — nunca deu erro no Windows (case-insensitive), só no CI (Linux). Corrigido em `fix/inertia-page-paths-case`, branch separada a partir da main, fora do escopo desta fase. Da mesma forma, uma data fixa em `FinancialExportTest` (Fase 5) que passou a cair no passado com o avanço do calendário real foi corrigida em `fix/financial-export-test-date`.

## Pronto quando

Um workspace novo nasce com 14 dias de trial; convidar além de 1 assento no plano Individual é bloqueado; trial vencido ou pagamento atrasado trava escrita e libera leitura; um admin assina pelo checkout hospedado do Asaas e o status vira "em dia" quando o webhook confirma o pagamento — reentrega do mesmo webhook não duplica nada; `is_founding_partner` nunca vê tela travada. Tudo isolado por tenant. `pint`, `npm run types`, `npm run build`, `npm run test:js` e `php artisan test` verdes, suíte maior que a da Fase 6 (476 PHP / 58 Vitest). Sandbox real validado manualmente com credenciais do Asaas antes de considerar produção pronta.
