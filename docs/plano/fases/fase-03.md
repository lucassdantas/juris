# Fase 3 — Agenda, Prazos e "Meu Dia" (plano detalhado)

Plano executado desta fase e as decisões tomadas, com o porquê. O que ficou construído está documentado em [modulos/agenda-prazos.md](../../modulos/agenda-prazos.md).

## Objetivo

Ligar o dado real de prazo no sistema: o advogado abre o Juris e sabe **o que vence hoje**. Entrega o `calendar_events`, o semáforo real na lista de processos (que até aqui mostrava "— sem prazo"), a agenda semanal, a home Meu Dia e os avisos (sino + e-mail diário).

## Decisões

### 1. Fonte do semáforo da lista = prazo fatal + audiência
O `next_deadline` de um processo é o próximo evento **não cumprido** do tipo **prazo fatal ou audiência** — os dois compromissos inescapáveis (peça a protocolar, data a comparecer). Reunião e lembrete aparecem na agenda mas não colorem o processo, para o semáforo não virar ruído. Alternativas descartadas: "só prazo fatal" (deixaria audiência sem destaque na lista) e "qualquer evento" (um lembrete trivial pintaria o processo).

### 2. Semáforo derivado em runtime, com timezone explícito
O estado nunca é gravado (evita estado inconsistente); é calculado de `starts_at` + `completed_at` comparando fronteiras de dia em `America/Sao_Paulo` **explícito**, sem confiar no config global. É a peça mais testada da fase, incluindo o caso de fronteira 23:59 SP vs. meia-noite UTC.

### 3. `timestamp` naïve, não `timestamptz`
Para determinismo entre SQLite (dev/CI local) e Postgres (CI/prod), já que a config do Postgres não fixa o timezone de sessão. O domínio é dono do fuso. Registrado no ADR [001](../../decisoes/001-semaforo-de-prazo-e-timezone.md).

### 4. Sino + e-mail são a mesma notificação
`DailyDeadlineDigest` sai por `database` (sino) e `mail` (e-mail matinal), disparada por um job agendado às 07:00 SP, escopado por tenant. Entrega completa como previa o plano-geral, testada com `Notification::fake`/`Mail::fake` (sem SMTP no dev).

### 5. Dias úteis: adiados na entrega, feitos no fechamento
A data do prazo nasceu manual (ADR [002](../../decisoes/002-contagem-de-prazo-em-dias-uteis-pendente.md)) e o motor veio logo depois, numa fatia própria de fechamento da fase: `BusinessDayCalculator` com feriados nacionais calculados, feriados do escritório em tabela, recesso, prazo em dobro e o termo inicial do DJe. Ver ADR [003](../../decisoes/003-motor-de-dias-uteis.md).

### 6. Nomes sem ambiguidade nos dois calculadores
`DeadlineCalculator` era o semáforo no código e o motor de dias úteis nos docs. O nome foi aposentado: `DeadlineStatusCalculator` responde *"que cor?"*, `BusinessDayCalculator` responde *"que data?"*, e o fuso do domínio mora em `LegalTime::TIMEZONE`.

## Entregue

- **Domínio:** `CalendarEventType`, `DeadlineState`, `DeadlineStatusCalculator`, `DeadlineLabel`, `LegalTime`.
- **Dados:** migrations `calendar_events` e `notifications`; model `CalendarEvent`; relação `LegalCase::nextDeadline()` (sem N+1).
- **Aplicação:** Actions (create/update/delete/complete/reopen), FormRequests com normalização de horário, `CalendarEventPolicy`, `AgendaQuery`, `SendDailyDeadlineDigests`, comando + schedule.
- **HTTP:** `DashboardController` (Meu Dia), `AgendaController`, `CalendarEventController`, `NotificationController`; sino compartilhado via Inertia.
- **Front:** Meu Dia, agenda semanal, `EventFormDialog`, `EventCard`, sino, item Agenda na sidebar, aba "Agenda & prazos" no Hub, semáforo real na lista.
- **Seeder:** cenário demo com os três estados + digest.
- **Testes:** 3 arquivos unit + 6 feature (isolamento de tenant em cada recurso).

### Fechamento da fase (fatia posterior)

- **Domínio:** `NationalHolidays`, `HolidayCalendar`, `BusinessDayCalculator`, `DeadlineComputation`, enums `DeadlineStartRule` e `HolidayScope`.
- **Dados:** migration `holidays`, model + factory, `WorkspaceHolidayProvider`.
- **Aplicação:** Actions `CreateHoliday`/`DeleteHoliday`, `HolidayPolicy`, `StoreHolidayRequest`, `CalculateDeadlineRequest`.
- **HTTP:** `Settings\HolidayController`, `Deadlines\CalculateDeadlineController` (`POST agenda/prazos/calcular`).
- **Front:** `DeadlineWizard` no formulário de prazo fatal, página Configurações → Feriados.
- **Testes:** +3 unit (tabela exaustiva do motor) e +3 feature (CRUD, autorização e cálculo, com isolamento de tenant em cada um).

## Pronto quando (atingido)

Advogado abre o Meu Dia e vê o que vence hoje/está vencido; a lista de processos acende os três estados do semáforo; a agenda semanal é navegável; concluir um prazo tira a cor; o sino traz o digest; **e o sistema calcula a data do prazo em dias úteis pelo CPC**. `pint`, `npm run types`, `npm run build` e `php artisan test` (282) verdes.
