# Segurança, Logs e LGPD

Dados de processos judiciais são dados pessoais sensíveis (podem revelar situação criminal, familiar, financeira). LGPD se aplica integralmente; vazamento aqui destrói o produto e expõe você juridicamente. Segurança não é fase — é regra transversal desde a Fase 0.

## 1. Validação e filtragem de entrada (sua exigência: "filtrando os valores sempre")

- **Toda** entrada externa (form, query string, webhook, upload) passa por FormRequest com regras explícitas. `$request->validated()` sempre; `$request->all()` proibido em escrita.
- Campos de domínio validam duas vezes: FormRequest (formato) + Value Object (semântica — dígito de CPF/CNPJ/CNJ, dinheiro não-negativo onde aplicável).
- IDs vindos do usuário nunca vão direto para query: rota → route model binding **já escopado pelo workspace** (`Route::model` resolve dentro do global scope do tenant) → Policy.
- Saída: Inertia/React escapa por padrão; `dangerouslySetInnerHTML` proibido salvo sanitização explícita (única exceção prevista: corpo de modelo de documento, sanitizado no backend).
- SQL: apenas Eloquent/Query Builder com bindings. `whereRaw` com interpolação de variável = bug.
- Uploads: whitelist de MIME real (finfo, não extensão), limite de tamanho, nome de arquivo aleatório, storage privado fora do webroot, download só via rota autenticada + Policy. Nada de servir upload direto pelo nginx. **Implementado na Fase 4 — ver detalhe abaixo.**

### Uploads, como ficou de fato (Fase 4)

A regra acima virou código em [modulos/documentos.md](../modulos/documentos.md); o que importa reter:

- **Três camadas na validação, e a terceira não é redundante.** `mimetypes:` lê o conteúdo (finfo); `extensions:` mantém o nome honesto; a regra `SafeUpload` exige que os dois **concordem entre si** — sem ela, um executável renomeado para `.pdf` passaria se o tipo real dele estivesse em qualquer ponto da whitelist. Há teste para o executável disfarçado e para o webshell PHP disfarçado.
- **ZIP e RAR estão fora da whitelist**, porque não há como inspecionar o conteúdo de um compactado: aceitá-los seria um buraco exatamente na verificação acima.
- **Nada que o usuário digita vira caminho:** o arquivo é gravado como `{workspace_uuid}/{document_uuid}/{40 aleatórios}.{ext}`, e o nome original passa por `basename()` e só reaparece no `Content-Disposition`.
- **Uma porta só:** disco `documents` fora do webroot, sem URL pública, sem `serve`. Download por rota autenticada com `auth` + `verified` + global scope (documento de outro escritório é 404) + `DocumentPolicy`, sempre `attachment` e `X-Content-Type-Options: nosniff` — o navegador nunca renderiza um upload.
- **Antivírus (ClamAV) ficou fora**, conscientemente: enquanto quem envia é o próprio escritório, a whitelist + verificação de conteúdo cobrem o vetor realista. Reavaliar quando terceiros passarem a enviar arquivos (portal do cliente, Fase 10).
- Rate limiting: login (5/min), busca CNJ, abertura de tickets, endpoints de webhook.

## 2. Autenticação e autorização

- Senhas: bcrypt (padrão Laravel), política de senha mínima 8 + verificação de e-mail obrigatória.
- Sessões: cookie `Secure`, `HttpOnly`, `SameSite=Lax`; CSRF do Laravel em tudo (Inertia já integra).
- **Camadas de autorização, nas três sempre:**
  1. Global scope de tenant (`BelongsToWorkspace`) — impossível carregar dado de outro workspace por engano;
  2. Policy por model (papel: admin/lawyer/assistant) — quem pode ver/editar o quê;
  3. Middleware de área (`admin` = guard staff separado; portal do cliente terá guard próprio).
- Painel admin (`/admin`): exige `is_staff`, sessão própria, e **read-only sobre dados jurídicos dos tenants** — staff vê metadados (contadores, plano, pagamento, erros), não o conteúdo dos processos. Isso é postura LGPD séria e argumento de venda.

## 3. Logs (sua exigência: "quero logs!")

Quatro canais distintos, todos JSON estruturado (Monolog), com `request_id` (middleware gera UUID por request, propagado a jobs):

| Canal | O que registra | Onde |
|---|---|---|
| `app` | fluxo geral, warnings, info operacional | arquivo diário, retenção 14d |
| `audit` | **tabela `audit_logs`** — toda escrita em dado jurídico/financeiro: quem, o quê, antes/depois, IP | banco, append-only, retenção longa |
| `security` | logins (ok/falha), reset de senha, mudança de papel, acesso negado por Policy, downloads de documento | arquivo diário, retenção 90d |
| `financial` | criação/baixa de lançamentos, eventos de webhook de pagamento, mudanças de assinatura | arquivo + refletido em `audit_logs` |

- Exceções: handler grava em `error_logs` (para o painel admin) **e** envia ao Sentry (plano free, 5k eventos/mês). Sentry dá stack trace, agrupamento e alerta por e-mail de graça.
- **Nunca logar:** senha, token, conteúdo de documento, CPF completo (mascarar: `123.***.***-00`).
- Auditoria implementada via observer/trait `Auditable` nos models sensíveis — automática, não depende de lembrar de chamar.

## 4. Proteção de dados (LGPD)

- Criptografia em trânsito: HTTPS obrigatório (Let's Encrypt), HSTS.
- Em repouso: disco da VPS criptografado (opção do provedor) + campos ultra-sensíveis se surgirem via `encrypted` cast do Laravel.
- Backups criptografados antes de subir para object storage (ver docs/infra/hospedagem-e-custos.md).
- Minimização: só coletar o que o produto usa. `document` (CPF/CNPJ) é o único dado sensível estrutural no MVP.
- Direitos do titular: exclusão de workspace = soft delete + rotina de purge definitivo após 30 dias (job agendado); **portabilidade (art. 18, V) implementada** — Configurações → Meus dados exporta pessoas, processos, andamentos, agenda, financeiro e os documentos de verdade em CSV + JSON + ZIP, sob fila, restrito a admin, com 72h de validade (ver [decisoes/008-exportacao-de-dados-do-usuario.md](../decisoes/008-exportacao-de-dados-do-usuario.md)).
- Termos de uso + política de privacidade antes de abrir para os pilotos (mesmo gratuito).

## 5. Cabeçalhos e hardening HTTP

Middleware de security headers: `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, CSP básica (self + vite assets). Cookies e sessão conforme item 2. `APP_DEBUG=false` em produção (checado no deploy script).

## 6. Dependências e CI

- `composer audit` + `npm audit` no CI; Dependabot ligado no GitHub.
- Secrets só em `.env` (fora do git) — `.env.example` sempre atualizado sem valores reais.
