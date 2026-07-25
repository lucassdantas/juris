# Fase 2 — Processos e Hub do Processo

## Objetivo

Dar sentido às Pessoas cadastradas na Fase 1: o processo é o que vincula cliente, partes e histórico. É a base sobre a qual Agenda/Prazos (Fase 3) e Financeiro (Fase 5) se apoiam.

**Pronto quando:** o fluxo cliente → processo → partes → andamentos funciona de ponta a ponta, com lista filtrável e Hub do processo (visão geral, partes, timeline).

## Decisões tomadas

### `team_members` mínima, à frente da Fase 6

O schema já definia `legal_cases.responsible_id → team_members`, mas a tabela completa (convites, promoção de responsável a usuário, papéis de equipe) é da Fase 6. Criar essa tabela **mínima** agora — só as colunas do schema, sem UI de gestão — evita reapontar a FK de `legal_cases` depois. O registro de uma conta cria automaticamente o `team_member` do dono (`RegisterUser`), então todo workspace nasce com alguém para ser responsável.

### Semáforo de prazo: componente pronto, dado adiado

O design pede semáforo de prazo na lista de processos (tela 1b). Prazos são de `calendar_events`, que só existe na Fase 3. Construímos `DeadlineBadge` — a fonte única do semáforo exigida pelo design — mas `next_deadline` vem sempre `null` do backend até a Fase 3 alimentar o dado real. A lista mostra "— sem prazo" em vez de inventar um estado.

### CNJ: dígito verificador com Módulo 97-10 (ISO 7064)

`App\ValueObjects\Cnj` valida o número completo (Resolução CNJ 65/2008), não só o formato. O cálculo do dígito verificador foi conferido contra duas descrições independentes do algoritmo oficial antes da implementação — um número errado nesse domínio significa processo errado e prazo perdido.

### Cliente é sempre uma `case_party`

Ao criar um processo, `CreateLegalCase` cria automaticamente uma `CaseParty` do cliente (`role=client`, `is_client=true`). Isso mantém os dois vocabulários do design (o "cliente" da Fase 1 e as "partes" da Fase 2) sempre sincronizados — nunca existe processo cujo cliente não apareça na aba Partes.

## Entregue

- VO `Cnj` + `ValidCnj` (regra de validação).
- Enums: `CaseStatus`, `CasePhase`, `CaseArea`, `CasePartyRole`, `MovementSource`.
- Migrations: `team_members`, `legal_cases`, `case_parties`, `case_movements`.
- Models, Factories, Actions (`CreateLegalCase`, `UpdateLegalCase`, `ArchiveLegalCase`, `AttachParty`, `DetachParty`, `AddMovement`, `DeleteMovement`).
- `LegalCasePolicy` (mesmo padrão de `PersonPolicy`: assistente cria/edita, não arquiva).
- Frontend: lista com busca e filtros (1b/2b), cadastro manual (3a), Hub do processo com abas Visão geral/Partes/Andamentos (1c).
- Testes: unitário do VO Cnj, feature de CRUD/validação/autorização/isolamento de tenant para processos, partes e andamentos.

## Bugs encontrados e corrigidos durante a fase

- **`JsonResource` envelopava recursos únicos em `data`.** Um `LegalCaseResource` enviado como prop do Inertia chegava em `legalCase.data.title`, não `legalCase.title`. Corrigido com `JsonResource::withoutWrapping()` global (coleções paginadas não são afetadas — o `data` delas vem do paginator).
- **Mass assignment de `workspace_id` fora de contexto autenticado.** `RegisterUser` cria o `team_member` do dono **antes** do login existir, então o hook de auto-preenchimento de `BelongsToWorkspace` (que depende de `Auth::user()`) não tem como agir, e `workspace_id` não é `$fillable`. Corrigido com `$model->workspace()->associate($workspace)` em vez de passar `workspace_id` no array do `create()`. O mesmo padrão foi necessário no `DemoSeeder`, que já tinha esse problema latente desde a Fase 1 (mascarado em CI porque os testes sempre criam dados dentro de um contexto autenticado).

Ver [docs/modulos/processos.md](../../modulos/processos.md) para os detalhes de arquitetura e testes.
