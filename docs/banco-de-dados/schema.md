# Banco de Dados — Schema Completo

PostgreSQL 16. IDs: `bigint` autoincrement (`id()`) + coluna `uuid` única nos recursos expostos em URL (evita enumeração de IDs). Todas as tabelas de dados do cliente têm `workspace_id` (FK, indexada, `cascadeOnDelete`) + `created_at/updated_at`. Soft deletes (`deleted_at`) onde indicado — dado jurídico não some, é arquivado.

Convenção de dinheiro: `*_cents bigint` — sempre centavos. Datas de prazo: `date`; horários: `timestamptz`.

## Núcleo / Tenancy

**workspaces** — o escritório/conta (tenant)
| coluna | tipo | notas |
|---|---|---|
| id, uuid | | |
| name | string | "Costa & Lemos" |
| plan | enum: individual, office | |
| trial_ends_at | timestamptz null | |
| is_founding_partner | bool default false | pilotos gratuitos |
| settings | json | preferências não-relacionais |

**users** — quem loga (ocupa assento)
| coluna | tipo | notas |
|---|---|---|
| id, uuid, workspace_id | | |
| name, email (unique), password | | |
| role | enum: admin, lawyer, assistant | papel dentro do workspace |
| oab_number | string null | "OAB/RJ 145.230" |
| is_staff | bool default false | acesso ao /admin do SaaS (você) |
| email_verified_at, remember_token, last_login_at | | `email_verified_at` também marca um convite (Fase 6) como aceito |
| invited_at, invited_by | timestamptz null, FK users null | quem convidou e quando (Fase 6) |
| deactivated_at | timestamptz null | acesso revogado sem apagar o usuário (Fase 6) |

**team_members** — advogados/responsáveis cadastrados, com ou sem login (design 4b)
| coluna | tipo | notas |
|---|---|---|
| id, workspace_id | | |
| user_id | FK null | null = "responsável sem acesso" (grátis) |
| name, oab_number, email, phone | | |
| title | string null | "correspondente · Niterói" |
| deleted_at | | |

> Processos apontam para `team_members`, não para `users`. Promover a usuário = criar `user` e preencher `user_id`. É o modelo assento vs. responsável do design.

> **Sem tabela `invitations`** (rascunho inicial deste doc previa uma). O convite da Fase 6 reaproveita `password_reset_tokens` — cria o `User` na hora e usa o mesmo broker de "esqueci minha senha" do Laravel. Ver [ADR 009](../decisoes/009-convite-reaproveita-redefinicao-de-senha.md).

**holidays** — dias não úteis **próprios do escritório** (fase 3, fechamento)
| coluna | tipo | notas |
|---|---|---|
| id, uuid, workspace_id | | |
| date | date | gravada como string `'Y-m-d'` por accessor — o cast `date` do Eloquent grava `00:00:00`, que o Postgres trunca e o SQLite não, divergindo `unique`/`BETWEEN` entre os bancos |
| name | string | "Aniversário da cidade" |
| scope | enum: state, municipal, court | nacional **não** entra aqui |
| recurs_annually | bool default false | datas fixas repetem em cada ano |
| created_by | FK users null | |

> Índice único `(workspace_id, date)`. Os feriados **nacionais** (fixos e móveis) são calculados em código por `NationalHolidays`, sem linha no banco: seed anual seria dívida que vence sozinha. Alterar esta tabela muda as datas que o motor de prazos calcula — escrita só de admin/advogado, e auditada. Ver [decisões/003](../decisoes/003-motor-de-dias-uteis.md).

## Pessoas e Processos

**people** — clientes, partes contrárias, advogados externos, peritos (papel é definido POR processo)
| coluna | tipo | notas |
|---|---|---|
| id, uuid, workspace_id | | |
| type | enum: individual, company | PF/PJ |
| name | string | razão social ou nome completo |
| display_name | string null | "Delta" |
| document | string null | CPF/CNPJ **validado por VO**; unique (workspace_id, document) |
| email, phone | null | |
| main_contact | string null | "Sônia Prado — gerente jurídica" |
| notes | text null | |
| portal_access_at | timestamptz null | portal do cliente (fase 10) |
| deleted_at | | |

**legal_cases** — processos e casos consultivos
| coluna | tipo | notas |
|---|---|---|
| id, uuid, workspace_id | | |
| title | string | "Consultoria — revisão contratual Delta" |
| cnj_number | string null | validado (VO Cnj); null = pré-processual; unique (workspace_id, cnj_number) |
| status | enum: active, suspended, archived | |
| phase | enum: pre_litigation, initial, discovery, judgment, appeal, execution | fase |
| area | enum: civil, labor, family, tax, criminal, other | + `area_detail` string null |
| court | string null | "7ª Vara Cível — TJRJ" |
| claim_amount_cents | bigint null | valor da causa |
| responsible_id | FK team_members | responsável principal |
| client_id | FK people | cliente do caso |
| description | text null | |
| monitoring_enabled | bool default false | acompanhamento automático (fase 9) |
| deleted_at | | |

Índices: (workspace_id, status), (workspace_id, responsible_id), cnj_number.

**case_parties** — papéis de pessoas no processo
workspace_id, legal_case_id, person_id, role (enum: plaintiff, defendant, client, opposing_counsel, expert, witness, other), is_client bool, note string null. Unique (legal_case_id, person_id, role).

**case_movements** — linha do tempo (andamentos)
workspace_id, legal_case_id, occurred_on date, title, description text null, source (enum: manual, court_api), external_id string null (dedupe do DataJud), created_by FK users null. Índice (legal_case_id, occurred_on).

## Agenda e Prazos

**calendar_events**
| coluna | tipo | notas |
|---|---|---|
| id, uuid, workspace_id | | |
| legal_case_id | FK null | |
| type | enum: fatal_deadline, hearing, meeting, reminder | |
| title, location string null, notes text null | | |
| starts_at | timestamp | prazo fatal = 23:59 do dia (fuso SP) |
| ends_at | timestamp null | |
| completed_at | timestamp null | prazo cumprido |
| assigned_to | FK team_members null | |
| created_by | FK users null | |

Índices: (workspace_id, starts_at), (legal_case_id). O semáforo é derivado em runtime de `starts_at` + `completed_at` — nunca armazenado (evita estado inconsistente). Colunas de horário são `timestamp` (naïve), não `timestamptz`: round-trip determinístico entre SQLite e Postgres, com o fuso `America/Sao_Paulo` tratado explicitamente na camada de domínio — ver [decisoes/001](../decisoes/001-semaforo-de-prazo-e-timezone.md).

**notifications** — tabela padrão do Laravel (sino + Meu Dia).

## Documentos

**documents**
workspace_id, uuid, legal_case_id FK null, folder (enum: general, template), name, disk_path (aleatório, privado), mime_type, size_bytes, source (enum: upload, court_api, ai_draft, template), uploaded_by FK users null, deleted_at. Índice (workspace_id, legal_case_id).

**document_versions** — document_id, version int, disk_path, size_bytes, created_by, created_at. (Versão atual = a de maior `version`.)

**document_templates** — workspace_id, name, body text (modelo com placeholders), created_by.

## Financeiro (do escritório — controle de honorários)

**financial_entries**
| coluna | tipo | notas |
|---|---|---|
| id, uuid, workspace_id | | |
| legal_case_id | FK null | |
| person_id | FK null | devedor/cliente |
| type | enum: contract_fee, success_fee, monthly_fee, court_cost, expense | |
| direction | enum: income, expense | |
| description | string | |
| amount_cents | bigint | total |
| installments_count | int default 1 | |

**financial_installments** — parcela é o que vence e é pago
financial_entry_id, workspace_id, number int (3 de 6), due_date date, amount_cents, paid_at date null, paid_amount_cents bigint null, payment_method string null. Índices (workspace_id, due_date), (workspace_id, paid_at). Status (aberto/pago/atrasado) derivado de `due_date` + `paid_at`.

## Documentos (fase 4)

**documents** — o documento como identidade (os bytes ficam nas versões)
| coluna | tipo | notas |
|---|---|---|
| id, uuid, workspace_id | | |
| legal_case_id | FK null | null = documento solto ou modelo |
| title, description | | |
| is_template | bool default false | modelo, para copiar em processos |
| created_by | FK users null | |
| deleted_at | | soft delete — documento pode ser prova |

**document_versions** — os bytes, um registro por upload
| coluna | tipo | notas |
|---|---|---|
| id, uuid, document_id, workspace_id | | workspace_id desnormalizado: escopo no download sem join |
| version | int | único por documento; a atual é a maior |
| disk, path | string | `disk` gravado para que migrar a S3 não órfãe o que já existe |
| original_name | string | o nome do usuário — **nunca** vira caminho, só cabeçalho de download |
| mime_type | string | detectado do **conteúdo** (finfo), não da extensão |
| size_bytes | bigint | |
| checksum | string(64) | sha256 — prova que os bytes não foram trocados |
| uploaded_by | FK users null | |

> Único `(document_id, version)`. O arquivo vai para o disco `documents` (`storage/app/private/documents`, **fora do webroot**) com nome aleatório sob `{workspace_uuid}/{document_uuid}/`. Enviar de novo cria a próxima versão — nunca sobrescreve. Ver [decisões/005](../decisoes/005-armazenamento-de-documentos.md).

## Billing do SaaS (fase 7)

**subscriptions** — workspace_id, gateway (string: 'asaas'), gateway_customer_id, gateway_subscription_id, plan, seats int, price_cents, status (enum: trialing, active, past_due, canceled), current_period_ends_at, canceled_at.

**subscription_payments** — subscription_id, workspace_id, gateway_payment_id (unique — idempotência de webhook), amount_cents, status (pending, confirmed, refused, refunded), method (pix, boleto, card), due_date, paid_at, invoice_url.

**webhook_calls** — gateway, event_type, payload json, processed_at, error text null. (Todo webhook é gravado cru antes de processar — debug e reprocessamento.)

## Observabilidade e Suporte

**audit_logs** — trilha de auditoria (LGPD / responsabilização)
workspace_id null, user_id null, action (string: 'legal_case.updated'), auditable_type, auditable_id, old_values json null, new_values json null, ip_address, user_agent, created_at. **Sem update/delete — append-only.** Índices (workspace_id, created_at), (auditable_type, auditable_id).

**error_logs** — espelho de exceções para o painel admin
exception_class, message, file, line, trace text (truncado), request_id, url, user_id null, workspace_id null, resolved_at null, created_at. Alimentada pelo handler de exceções; complementa (não substitui) Sentry.

**tickets** — workspace_id, uuid, opened_by FK users, subject, status (enum: open, answered, waiting_customer, closed), priority (low, normal, high), closed_at.

**ticket_messages** — ticket_id, author_type (enum: customer, staff), user_id, body text, created_at. Anexos via `documents`? Não — tabela própria simples `ticket_attachments` (ticket_message_id, disk_path, name, mime_type, size_bytes) para não misturar com documentos jurídicos do tenant.

## Estratégia de migrations

- Uma migration por tabela na criação da fase; alterações posteriores = migration nova (`add_x_to_y_table`). **Nunca editar migration commitada** — o histórico de migrations É o histórico do banco que você pediu.
- FKs sempre com `constrained()` + política explícita (`cascadeOnDelete` para filhos do workspace; `restrictOnDelete` onde perder o vínculo seria perigoso — ex.: `financial_installments` → `financial_entries`).
- Seeders: `DevSeeder` (dados fake de desenvolvimento via factories, espelhando o cenário do design — Marina, Delta, etc.) e `ProductionSeeder` (só dados essenciais: seu usuário staff). Nunca dados fake em produção.
