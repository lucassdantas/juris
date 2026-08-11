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

*(preenchido ao final da fase — ver commits `feat(fase-7): ...`)*

## Pronto quando

Um workspace novo nasce com 14 dias de trial; convidar além de 1 assento no plano Individual é bloqueado; trial vencido ou pagamento atrasado trava escrita e libera leitura; um admin assina pelo checkout hospedado do Asaas e o status vira "em dia" quando o webhook confirma o pagamento — reentrega do mesmo webhook não duplica nada; `is_founding_partner` nunca vê tela travada. Tudo isolado por tenant. `pint`, `npm run types`, `npm run build`, `npm run test:js` e `php artisan test` verdes, suíte maior que a da Fase 6 (476 PHP / 58 Vitest). Sandbox real validado manualmente com credenciais do Asaas antes de considerar produção pronta.
