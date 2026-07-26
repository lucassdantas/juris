# Juris — Sistema de Gestão Jurídica (SaaS)

Sistema para advogados e escritórios: processos, prazos, agenda, financeiro, documentos, equipe e cobrança por assento. Domínio sensível: lida com liberdade de pessoas, prazos fatais e valores altos. **Correção > velocidade.**

## Stack

- **Backend:** Laravel 12 (PHP 8.3+), monolito modular
- **Frontend:** Inertia.js v2 + React 18 + TypeScript + Tailwind CSS
- **Banco:** PostgreSQL 16 (portável — ver regras de portabilidade abaixo)
- **Fila/Cache:** driver `database` no início; Redis quando escalar
- **Testes:** Pest (unit + feature/integration)
- **Design:** ver `Juris Redesign.html` e `docs/design/design-system.md` — serifada editorial, verde-tinta (#22382F) sobre papel quente (#EBE8E1), dourado (#B07C24)

## Comandos

```bash
composer dev          # servidor + vite + queue (dev)
php artisan test      # todos os testes
php artisan test --filter=NomeDoTeste
vendor/bin/pint       # formatação PHP
npm run build         # build de produção
npm run types         # checagem TypeScript
```

## Arquitetura (resumo — detalhes em docs/arquitetura/visao-geral.md)

Camadas, do HTTP para dentro:

```
Controller (fino) → FormRequest (validação) → Action/Service (regra de negócio)
                                                  → Model/Eloquent (persistência)
Resposta: Inertia::render + DTOs de resposta (nunca Model cru pro front)
```

- **Actions de caso de uso único** em `app/Actions/{Modulo}/` (ex.: `App\Actions\LegalCases\CreateLegalCase`). Uma classe = um caso de uso, método `execute()`.
- **Sem repository pattern genérico** sobre o Eloquent (over-engineering). Queries complexas/reutilizadas viveem em Query classes (`app/Queries/`) ou scopes no Model.
- **Value Objects** em `app/ValueObjects/`: `Money`, `Cnj` (número de processo), `Document` (CPF/CNPJ). Validação no construtor — instância existente = valor válido.
- **Interfaces (ports)** só onde há troca real prevista: `PaymentGateway`, `CourtDataProvider`. Implementações em `app/Services/{Gateway}/`. Bind no ServiceProvider via config.
- **Enums PHP nativos** para status/fases/tipos (`app/Enums/`). Nunca strings mágicas.

## Regras invioláveis

1. **Multi-tenant:** todo model de dados do cliente tem `workspace_id` + trait `BelongsToWorkspace` (global scope). Toda query nova deve estar escopada. Teste de isolamento é obrigatório para cada recurso novo.
2. **Dinheiro:** SEMPRE inteiro em centavos (`bigInteger` no banco, VO `Money` no código). Float para dinheiro é bug, sem exceção.
3. **Datas de prazo:** `date`/`datetime` com timezone `America/Sao_Paulo` explícito na camada de domínio. Cálculo de prazo processual tem teste unitário.
4. **Validação:** toda entrada externa passa por FormRequest. Nunca `$request->all()` em `create()`/`update()` — sempre `$request->validated()`.
5. **Autorização:** toda rota autenticada tem Policy ou middleware de papel. `authorize()` no FormRequest não substitui Policy.
6. **Auditoria:** ações de escrita em dados jurídicos/financeiros registram em `audit_logs` (quem, o quê, antes/depois). Ver `docs/seguranca/seguranca-e-lgpd.md`.
7. **Migrations:** nunca editar migration já commitada — sempre criar nova. Sem SQL vendor-specific (portabilidade de banco).
8. **Uploads:** validar MIME real (não extensão), armazenar fora do webroot com nome aleatório, servir via rota autenticada com Policy.

## Convenções

- **Código em inglês, UI em pt-BR.** Vocabulário do domínio: `workspace` (escritório/conta), `legal_case` (processo), `case_movement` (andamento), `case_party` (parte), `person` (pessoa), `calendar_event` (compromisso), `financial_entry` (lançamento), `deadline` (prazo).
- Controllers resource-style, rotas nomeadas, FormRequest por ação (`StoreLegalCaseRequest`).
- Componentes React: PascalCase em `resources/js/Components/{modulo}/`; páginas em `resources/js/Pages/`. Componente passou de ~200 linhas → extrair subcomponentes.
- Tipos TS compartilhados em `resources/js/types/`; espelham os DTOs do backend.
- Commits pequenos e descritivos; migrations acompanham o commit da feature que as usa.

## Testes (detalhes em docs/testes/estrategia.md)

- **Unit:** VOs, Enums, cálculo de prazos, regras puras — sem banco.
- **Feature (integration):** rota → banco real (Postgres de teste), com autenticação e workspace. Todo endpoint novo tem: caso feliz, validação rejeitando entrada inválida, e **teste de isolamento de tenant** (usuário A não vê dado do workspace B).
- Factories para todos os models. Nada de fixture manual em SQL.
- CI roda `pint --test`, `npm run types`, `php artisan test` em todo push.

## Documentação

**`docs/index.md` é o roteador** — sempre começar por ele. Um assunto por pasta:

- `docs/plano/` — o plano de fases ("plano de planos")
- `docs/arquitetura/` — camadas, padrões, decisões
- `docs/banco-de-dados/` — schema completo
- `docs/seguranca/` — segurança, logs, auditoria, LGPD
- `docs/testes/` — estratégia de testes e **como-validar.md** (roteiro de aceite por fase)
- `docs/infra/` — VPS, deploy, backups, custos
- `docs/design/` — design system e inventário de telas
- `docs/ambiente/` — setup de desenvolvimento
- `docs/modulos/` — um arquivo por módulo entregue (fundacao, pessoas, …)
- `docs/decisoes/NNN-titulo.md` — ADR curto: contexto, decisão, consequência

**Toda fase concluída atualiza, no mesmo commit:** o módulo em `docs/modulos/`, o roteiro em `docs/testes/como-validar.md`, o índice `docs/index.md`, e os testes (unitários + integração). Documentação desatualizada é bug.
