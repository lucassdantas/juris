# Módulo: Agenda, Prazos e "Meu Dia" (Fase 3)

Compromissos do escritório (prazos fatais, audiências, reuniões e lembretes), o semáforo de prazo alimentado por dado real, a home **Meu Dia**, a agenda semanal e os avisos (sino + e-mail diário).

É o coração do produto — responde *"o que vence hoje?"*. Num sistema jurídico, prazo perdido é o pior erro possível, então o cálculo do semáforo é a peça mais testada da fase.

## O semáforo é derivado, nunca armazenado

O estado (`danger` vermelho · `warning` âmbar · `ok` verde) **não** é uma coluna — seria uma cópia que envelhece sozinha (um prazo "em dia" vira "vencido" só pela passagem do tempo). Ele é calculado em runtime por `app/Support/Deadlines/DeadlineCalculator.php` a partir de `starts_at` + `completed_at`.

Regra, comparando **fronteiras de dia no fuso `America/Sao_Paulo`**:

| Situação (não cumprido) | Estado |
|---|---|
| vencido **ou** vence hoje (`dueDate ≤ hoje`) | `danger` (vermelho) |
| vence em 1 a 7 dias | `warning` (âmbar) |
| vence em mais de 7 dias | `ok` (verde) |
| cumprido (`completed_at` preenchido) | sem cor — não é prazo pendente |

Um prazo fatal **vencido e não cumprido** é o item mais urgente do sistema e tem que gritar vermelho.

## Timezone explícito na camada de domínio

`APP_TIMEZONE` já é `America/Sao_Paulo`, mas o cálculo **não confia no config global** (regra do CLAUDE.md): a constante de domínio `DeadlineCalculator::TIMEZONE` é usada explicitamente e os testes injetam o `now`. Isso evita um bug clássico — um prazo às 23:59 (SP) visto de um servidor em UTC, cuja meia-noite já passou, jamais pode virar "vencido" ou "amanhã". `tests/Unit/Deadlines/DeadlineCalculatorTest.php` prova exatamente esse caso de fronteira.

### Por que `timestamp` e não `timestamptz`

`calendar_events.starts_at/ends_at/completed_at` são `timestamp` (naïve), não `timestamptz`. Motivo: `timestamptz` depende do timezone de sessão do Postgres, que **não** é fixado na config deste projeto — o comportamento divergiria entre SQLite (dev/CI local) e Postgres (CI/produção). Com `timestamp` naïve o instante faz round-trip idêntico nos dois bancos (gravado e lido como parede-relógio de São Paulo, pois `APP_TIMEZONE=SP`), e o domínio já converte o fuso explicitamente. Ver [decisões/001](../decisoes/001-semaforo-de-prazo-e-timezone.md).

## O `next_deadline` da lista de processos: prazo fatal + audiência

Até esta fase, `LegalCaseListResource.next_deadline` era `null` fixo e a lista mostrava "— sem prazo". Agora ele é o **próximo evento não cumprido do tipo prazo fatal OU audiência** (os dois inescapáveis), via a relação `LegalCase::nextDeadline()` (`hasOne(...)->ofMany('starts_at', 'min')` filtrando `deadlineType()->pending()`). É carregada com `with('nextDeadline')` na lista — sem N+1. Reunião e lembrete vivem na agenda mas **não** pintam o semáforo (`CalendarEventType::countsAsDeadline()`).

O componente `resources/js/components/ui/deadline-badge.tsx` continua sendo a **fonte única** do semáforo — o mesmo em Meu Dia, na lista e no Hub.

## Tipos de evento

`CalendarEventType`: `fatal_deadline`, `hearing`, `meeting`, `reminder`. Um prazo fatal informado só com data é normalizado para **23:59:59** no fuso SP (`defaultTime()`); os demais, para 09:00. A normalização de `date` + `time`/`end_time` em instantes acontece em `StoreCalendarEventRequest::prepareForValidation`.

## Avisos: sino + e-mail diário, uma só notificação

`App\Notifications\DailyDeadlineDigest` sai pelos canais `database` (alimenta o sino) e `mail` (o e-mail matinal) — mesmo conteúdo. `App\Actions\Deadlines\SendDailyDeadlineDigests` monta o digest **um workspace por vez, com `workspace_id` filtrado explicitamente** (o comando roda sem usuário autenticado, então o global scope do `BelongsToWorkspace` fica inerte — errar isso vazaria prazo de um escritório no e-mail de outro; `DailyDeadlineDigestTest` prova o escopo). Só recebe quem tem prazo vencido ou vencendo hoje.

O comando `deadlines:send-digest` é agendado em `routes/console.php` para as **07:00 no fuso SP**. O sino aparece em todas as telas via a prop compartilhada `notifications` em `HandleInertiaRequests` (só do próprio usuário — nada cross-tenant).

## Camadas

```
DashboardController (Meu Dia) ─┐
AgendaController (semana)      ─┼─→ AgendaQuery (janelas de dia no fuso SP)
CalendarEventController        ─┘      → CalendarEvent (Model) + DeadlineCalculator
   → Store/UpdateCalendarEventRequest   (validação + normalização do horário)
   → Create/Update/Delete/Complete/ReopenCalendarEvent (Actions)
   ← CalendarEventResource (+ ::badge() para o semáforo do processo)
```

`CalendarEventController` é aninhado sob `agenda/eventos`; aceita `legal_case_id` no payload (criar a partir do Hub). Autorização por `CalendarEventPolicy`.

## Autorização

Três camadas, como todo recurso novo:
1. Global scope do workspace (evento de outro escritório é 404, não 403).
2. `CalendarEventPolicy` — todos criam/editam/concluem; **apagar um `fatal_deadline` exige admin/advogado** (destruir o registro de um prazo fatal é decisão de advogado, mesmo espírito do "assistente não arquiva processo").
3. Middleware `auth` + `verified`.

## Auditoria e exclusão

Todo escrever/editar/concluir/apagar de evento é auditado (`calendar_event.*`) pelo trait `Auditable`. Excluir um compromisso é **hard delete** (um compromisso cancelado não é histórico jurídico — diferente do processo, que é arquivado); a exclusão fica registrada na auditoria.

## Pendência registrada: contagem em dias úteis

Nesta fase a data do prazo é **informada manualmente**. A contagem processual em **dias úteis** (CPC art. 219: pula fins de semana, feriados nacionais e o recesso forense de 20/dez a 20/jan) é um motor à parte e fica para uma fase própria. Ver [decisões/002](../decisoes/002-contagem-de-prazo-em-dias-uteis-pendente.md).

## Testes

| Arquivo | Prova |
|---|---|
| `tests/Unit/Deadlines/DeadlineCalculatorTest.php` | semáforo exaustivo: vencido/hoje/≤7d/>8d, cumprido excluído, **fronteira de fuso** (23:59 SP vs. UTC virado), independência de timezone |
| `tests/Unit/Deadlines/DeadlineLabelTest.php` | textos pt-BR ("vence hoje", "vencido há N dias", "audiência em N dias", "Cumprido") |
| `tests/Unit/Enums/CalendarEventTypeTest.php` | `countsAsDeadline`, `defaultTime`, labels |
| `tests/Feature/Agenda/CalendarEventCrudTest.php` | criar (com/sem processo), editar, concluir/reabrir, apagar, auditoria, prazo fatal só-data → 23:59 |
| `tests/Feature/Agenda/CalendarEventValidationTest.php` | tipo inválido, título vazio, término antes do início, processo/responsável de outro workspace recusados |
| `tests/Feature/Agenda/CalendarEventAuthorizationTest.php` | **isolamento de tenant** (404), assistente não apaga prazo fatal |
| `tests/Feature/Agenda/AgendaTest.php` | janela da semana (seg–dom), navegação, **isolamento** |
| `tests/Feature/Agenda/MeuDiaTest.php` | contadores (vencidos/hoje/audiências), agenda do dia, **isolamento** |
| `tests/Feature/Cases/LegalCaseListDeadlineTest.php` | o semáforo **acende**: hoje→vermelho, +5d→âmbar, sem evento→sem prazo, cumprido excluído, vencido é o escolhido, **não vaza entre workspaces** |
| `tests/Feature/Deadlines/DailyDeadlineDigestTest.php` | envia só a quem tem prazo, **escopo por tenant**, nada quando não há prazo |

Como conferir na mão: [testes/como-validar.md](../testes/como-validar.md), seção Fase 3.
