# Estratégia de Testes

Framework: **Pest** (sobre PHPUnit). Banco de teste: Postgres real (mesmo engine de produção — SQLite em memória mente sobre tipos e constraints), com `RefreshDatabase`.

Pirâmide pragmática: muitos testes de feature (é onde mora o risco num CRUD SaaS), unit para lógica pura, poucos E2E (nenhum no início — Inertia feature tests já cobrem o contrato página/props).

## 1. Testes unitários (`tests/Unit`) — sem banco, milissegundos

Obrigatórios para tudo que é regra pura:
- **ValueObjects:** `Money` (soma, parcela com resto — 100/3 não pode perder centavo), `Cnj` (dígito módulo 97, formatação), `Cpf`/`Cnpj` (dígitos, rejeição de sequências).
- **`DeadlineStatusCalculator`:** o semáforo — vencido/hoje/≤7d/em dia, com a fronteira do dia em `America/Sao_Paulo` (o caso 23:59 SP visto de um servidor em UTC).
- **`BusinessDayCalculator`:** a contagem em dias úteis — feriados nacionais e do escritório, recesso forense, prorrogação quando início/vencimento caem em dia não útil, prazo em dobro, regra do DJe. **Módulo mais crítico do sistema** — tabela de casos extensiva; erro aqui = advogado perde prazo fatal.
- Enums (labels, transições de status permitidas), helpers de formatação.

## 2. Testes de feature/integração (`tests/Feature`) — rota → banco

Todo endpoint novo nasce com no mínimo quatro testes:
1. **Caso feliz:** request válido → 200/redirect, registro no banco com os valores certos, props Inertia corretas (`assertInertia`).
2. **Validação:** entradas inválidas rejeitadas (422) — incluindo os casos maliciosos óbvios (CNJ inválido, valor negativo, MIME errado).
3. **Isolamento de tenant:** usuário do workspace A recebe 404 ao acessar recurso do workspace B. **Inegociável, em todo recurso.**
4. **Autorização por papel:** assistant não consegue o que só admin/lawyer pode.

Além disso, por área:
- **Financeiro:** criação de parcelamento soma exatamente o total; baixa de parcela grava auditoria; status derivado correto na virada de data (usar `travelTo`).
- **Billing:** webhooks — evento duplicado processa uma vez (idempotência via `gateway_payment_id` unique); payload malformado grava em `webhook_calls` com erro e responde 200 (não vaza 500 pro gateway); assinatura → past_due → cancelamento.
- **Auditoria:** editar processo gera `audit_logs` com old/new values.
- **Uploads:** arquivo com extensão .pdf e MIME executável é rejeitado; download sem permissão → 403.
- **Jobs:** e-mail diário de prazos (com `Notification::fake`), acompanhamento DataJud com HTTP fake (`Http::fake` + fixtures JSON reais gravadas da API).

## 3. Dublês e serviços externos

- Gateways externos (Asaas, DataJud, BrasilAPI, Anthropic) **nunca** são chamados em teste: `Http::fake` com fixtures em `tests/Fixtures/`, ou fake da interface (`FakePaymentGateway` implementando `PaymentGateway`) registrado no container.
- O fake do gateway também serve para desenvolvimento local sem credenciais.

## 4. Frontend

- `npm run types` (tsc --noEmit) no CI — o grosso do erro de front em Inertia é contrato de props, e TS pega.
- Componentes com lógica real → **Vitest** + Testing Library (`npm run test:js`, `vitest.config.ts`, setup em `resources/js/testing/setup.ts`). Hoje cobrem: `formatCpf`/`formatCnpj`/`formatCnj`/`formatCentsAsCurrency` (`resources/js/lib/formatters.test.ts`), o semáforo `DeadlineBadge` e o `EventCard` (`resources/js/components/ui/deadline-badge.test.tsx`, `.../calendar/event-card.test.tsx`) e o `DeadlineWizard` (`.../calendar/deadline-wizard.test.tsx`, com `postJson` e `route` mockados). Componentes puramente visuais não têm teste próprio (custo > benefício agora).
- Componente novo com lógica de verdade (cálculo, máscara, formatação, condicional de exibição) nasce com o teste Vitest junto — não depois.

## 5. Factories e cenário

- Factory para todo model, com states expressivos: `LegalCase::factory()->withDeadlineToday()`, `FinancialInstallment::factory()->overdue()`.
- `tests/Pest.php` com helpers: `actingAsLawyer()`, `actingAsAdmin()`, `otherWorkspace()` — teste legível é teste mantido.

## 6. CI (GitHub Actions, gratuito)

Em todo push/PR: `vendor/bin/pint --test` → `npm run types` → `npm run build` → `php artisan test` (Postgres via service container) → `composer audit`. Deploy só parte de main verde.
