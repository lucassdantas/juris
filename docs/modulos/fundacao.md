# Módulo: Fundação (Fase 0)

O alicerce sobre o qual todo o resto é construído: quem loga, a que escritório pertence, e o registro de tudo que acontece.

## Multi-tenancy — isolamento entre escritórios

Cada conta é um **workspace** (escritório). Todo dado de cliente pertence a um.

- `app/Models/Workspace.php` — o tenant. Guarda plano, trial, e a flag `is_founding_partner` (advogados-piloto gratuitos).
- `app/Models/Concerns/BelongsToWorkspace.php` — **o trait mais importante do sistema**. Todo model de dados de cliente usa. Ele faz duas coisas:
  1. **Global scope:** qualquer query passa a filtrar pelo workspace do usuário autenticado, automaticamente. Esquecer um `where` deixa de ser uma falha de segurança.
  2. **Preenchimento no create:** grava o `workspace_id` sozinho.

Bypass só é legítimo dentro de jobs que varrem todos os escritórios, e exige `withoutGlobalScope('workspace')` explícito — fica visível na revisão de código.

- `app/Models/Concerns/HasPublicUuid.php` — expõe um UUID nas URLs em vez do id sequencial, para que ninguém descubra dados navegando por `/1`, `/2`, `/3`.

## Registro — criar conta cria o escritório

`app/Actions/Auth/RegisterUser.php` cria workspace e usuário admin **numa transação só**: ou os dois existem, ou nenhum. Não existe usuário órfão sem escritório.

O formulário aceita o nome do escritório; em branco, vira "Escritório de {nome}".

## Papéis

`app/Enums/UserRole.php` — `admin`, `lawyer` (advogado), `assistant` (assistente). As Policies de cada módulo consultam esse enum. Enum nativo, nunca string solta.

## Auditoria — a trilha do que mudou

`app/Models/Concerns/Auditable.php` grava em `audit_logs` toda criação, alteração e exclusão do model que o usa: **quem** fez, **o quê**, **valores antes e depois**, IP, navegador e o request-id.

Três garantias:
- **Append-only** — a aplicação nunca atualiza nem apaga linha de auditoria (`AuditLog` não tem `updated_at`).
- **Automática** — é um trait no model, não uma chamada que alguém pode esquecer.
- **Sem segredo** — senha, token e qualquer atributo `$hidden` são removidos antes de gravar. Há teste garantindo isso.

Consultar: `App\Models\AuditLog::latest()->first()->toArray()` no `php artisan tinker`.

## Logs

`app/Http/Middleware/AssignRequestId.php` dá a cada requisição um UUID, devolvido no cabeçalho `X-Request-Id` e injetado em todo log daquela requisição. Um erro relatado pelo usuário vira busca direta no log.

Canais em `config/logging.php`:

| Canal | Registra | Retenção |
|---|---|---|
| `daily` | fluxo geral da aplicação | 14 dias |
| `security` | logins, falhas, acessos negados, downloads | 90 dias |
| `financial` | lançamentos, baixas, webhooks de pagamento | 365 dias |
| `audit_logs` (tabela) | escrita em dado jurídico/financeiro | permanente |

`security` e `financial` saem em JSON — legíveis por máquina, prontos para o painel administrativo da Fase 8.

## Design system

Tokens em `resources/css/app.css`, extraídos do redesign: papel quente de fundo, verde-tinta na sidebar e títulos, dourado como acento, e o **semáforo de prazo** (`--color-deadline-danger/warning/ok`) que será o mesmo em todo o sistema. Fontes: serifada para títulos, sans para interface, mono para números de processo e valores.

## Testes desta fase

- `tests/Feature/Tenancy/WorkspaceIsolationTest.php` — prova que o escritório A não enxerga, conta nem alcança dado do escritório B, e que o `workspace_id` é preenchido sozinho.
- `tests/Feature/Audit/AuditLogTest.php` — prova que a alteração grava valores antes/depois com autor, e que senha nunca aparece na auditoria.
- `tests/Feature/Auth/RegistrationTest.php` — prova que registrar cria workspace + admin, com e sem nome de escritório.

Como conferir na mão: [testes/como-validar.md](../testes/como-validar.md), seção Fase 0.
