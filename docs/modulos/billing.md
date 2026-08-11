# Módulo: Billing (Fase 7)

Cobrança recorrente por assento via Asaas (Pix, boleto, cartão) atrás da interface `PaymentGateway`, trial de 14 dias, webhooks idempotentes e a tela "Plano e cobrança". Tudo atrás da flag `BILLING_ENABLED` — desligada, nenhum workspace é travado.

## O estado de cobrança é derivado, nunca gravado

Mesmo raciocínio do semáforo de prazo (ADR 001), `PaymentStatusCalculator` e `TeamMemberStatusCalculator`: `App\Support\Billing\WorkspaceBillingStatusCalculator` deriva `WorkspaceBillingStatus` a partir de três fatos — `workspaces.is_founding_partner`, `workspaces.trial_ends_at` e o status do último `SubscriptionPayment` — nunca uma coluna própria que dessincronizaria do fato assim que um webhook chegasse.

| Estado | Condição |
|---|---|
| `founding_partner` | `is_founding_partner = true` — vence tudo o resto |
| `canceled` | assinatura tem `canceled_at` preenchido |
| `active` | último pagamento `confirmed` |
| `past_due` | último pagamento `overdue` ou `refunded` — trava mesmo com trial ainda correndo |
| `trialing` | sem pagamento confirmado ainda, `trial_ends_at` no futuro |
| `trial_expired` | sem pagamento confirmado, trial já passou (ou nunca foi definido) |

Só os três últimos (`past_due`, `trial_expired`, `canceled`) travam escrita — `WorkspaceBillingStatus::locksWrite()`. Leitura nunca trava: um advogado nunca deveria ficar sem ver um prazo fatal por falta de pagamento.

## Assentos: fato ocupado vs. fato cobrado

`App\Support\Billing\SeatCounter::occupiedSeats()` conta `TeamMember`s com `user_id` preenchido e não desativado — um convite ainda pendente já conta (é o login que custa, não o aceite). `subscription.seats` é o fato *cobrado*, sincronizado pela Action `SyncSubscriptionSeats` depois de convidar, reativar ou desativar alguém (`App\Actions\Team`). Sem prorateio: o valor muda a partir do próximo ciclo, nunca no meio dele — o job `SyncSubscriptionSeatsWithGateway` roda fora do request (queued, `afterCommit`).

O único teto rígido é o plano Individual: `WorkspacePlan::maxSeats()` devolve 1, e `App\Support\Team\SeatLimitGuard` recusa convite/reativação que passaria disso. Escritório não tem teto — convidar sempre funciona, só aumenta o valor do próximo ciclo.

## Checkout hospedado, nunca captura de cartão

`StartSubscriptionCheckout` cria a assinatura no Asaas com `billingType: UNDEFINED` — o gateway devolve um link de checkout onde o próprio cliente escolhe Pix, boleto ou cartão. O sistema nunca vê nem armazena dado de cartão (ver [ADR 010](../decisoes/010-checkout-hospedado-asaas.md)). `ChangeSubscriptionPlan` troca entre Individual e Escritório sempre resincronizando o valor; `CancelSubscription` chama o gateway e grava `canceled_at`.

## Webhook idempotente, sem sessão

`AsaasWebhookController` (rota `POST /webhooks/asaas`, fora de `auth`/`verified`, isenta de CSRF) autentica pelo header `asaas-access-token` batendo com `ASAAS_WEBHOOK_TOKEN` — não há usuário logado num webhook. `BillingWebhookEvent.idempotency_key` (hash de evento+pagamento+status) garante que uma reentrega do mesmo webhook nunca duplica nem reprocessa: a segunda tentativa de `INSERT` bate no índice único e é ignorada.

`App\Support\Billing\AsaasPaymentEventMapper` traduz o `event` do payload (`PAYMENT_CONFIRMED`, `PAYMENT_OVERDUE`, `PAYMENT_REFUNDED`, …) para `SubscriptionPaymentStatus` — puro, testável sem simular um payload completo. O tenant certo vem do `gateway_subscription_id` do payload, nunca de sessão: `Subscription`/`SubscriptionPayment` usam `BelongsToWorkspace`, mas sem usuário autenticado o global scope não filtra nada — o isolamento vem da busca explícita por `gateway_subscription_id`.

## Trial e piloto gratuito

`RegisterUser` grava `trial_ends_at = now()->addDays(14)` na criação de todo workspace novo — fato sempre gravado, só passa a valer quando `BILLING_ENABLED` liga a fiscalização (`App\Http\Middleware\EnsureWorkspaceBillingIsCurrent`, GET/HEAD sempre passam, rotas de billing e logout são exceção).

Sem painel admin ainda (Fase 8), o período gratuito de piloto é concedido por comando:

```bash
php artisan workspace:grant-founding-partner {uuid-ou-id-do-workspace}
```

## Camadas

```
BillingController (show, subscribe, changePlan, cancel)      ─┐
AsaasWebhookController (handle)                                ┼─→ Actions (app/Actions/Billing) → Subscription / SubscriptionPayment
                                                                 │
   → SubscribeRequest/ChangePlanRequest → PaymentGateway (Asaas/Fake)
   ← SubscriptionPaymentResource
```

## Autorização

1. Global scope do workspace em `Subscription`/`SubscriptionPayment` — dado de outro escritório nunca aparece (webhook resolve por `gateway_subscription_id`, sem usuário autenticado).
2. `SubscriptionPolicy` — todos veem o próprio plano e status (`view`); assinar, trocar de plano e cancelar exigem admin (`manage`).
3. Middleware `auth` + `verified` nas rotas autenticadas; o webhook é público, autenticado por header.

## Testes

| Arquivo | Prova |
|---|---|
| `tests/Unit/Billing/WorkspaceBillingStatusCalculatorTest.php` | todas as combinações de estado, founding partner sobrepondo tudo |
| `tests/Unit/Billing/FakePaymentGatewayTest.php` | contrato do double: criar, atualizar assentos, cancelar |
| `tests/Feature/Billing/SeatCounterTest.php` | assento ocupado por convite pendente/ativo, não por "sem acesso" ou desativado, **isolamento de tenant** |
| `tests/Feature/Team/SeatLimitTest.php`, `SeatLimitGuardTest.php` | plano Individual barrado no 2º assento, Escritório sem teto |
| `tests/Feature/Billing/EnsureWorkspaceBillingIsCurrentTest.php` | flag desligada não trava nada, trial em andamento libera, trial vencido trava escrita e libera leitura, founding partner nunca trava, logout sempre liberado |
| `tests/Feature/Billing/SyncSubscriptionSeatsTest.php` | sem assinatura é no-op, com assinatura despacha o job após commit |
| `tests/Feature/Billing/CheckoutTest.php` | criar, reaproveitar em vez de duplicar, limite de assentos, autorização, trocar de plano, cancelar |
| `tests/Feature/Billing/AsaasWebhookTest.php` | token errado, **idempotência** (reentrega não duplica), assinatura desconhecida não quebra, atraso trava a escrita, isolamento de tenant |
| `tests/Feature/Billing/BillingPageTest.php` | dados corretos na tela, **isolamento de tenant** no histórico de pagamentos |
| `tests/Feature/Console/GrantFoundingPartnerTest.php` | concede por uuid/id, idempotente, workspace inexistente falha sem quebrar |

Como conferir na mão: [testes/como-validar.md](../testes/como-validar.md), seção Fase 7.

## O que ficou de fora, e por quê

- **Emissão de nota fiscal**: o Asaas oferece integrada, mas só faz sentido com receita real além dos pilotos.
- **Cupons além do founding partner 100%**: nenhum piloto pediu desconto parcial ainda; se pedir, é uma tabela de cupons, não um redesenho.
- **Downgrade automático por falta de uso**: hoje trocar de plano é sempre uma ação explícita do admin.
- **Painel admin para conceder founding partner pela UI**: fica para a Fase 8, o comando artisan cobre a necessidade agora.
