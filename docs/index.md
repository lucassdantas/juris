# Documentação do Juris — índice

Ponto de entrada da documentação. Cada assunto tem sua pasta; este arquivo diz **onde encontrar o quê**.

## 📍 Estado atual do projeto

*Atualizado em 11/08/2026.*

| | |
|---|---|
| **Fases concluídas** | Fase 0 (Fundação), Fase 1 (Pessoas), Fase 2 (Processos), Fase 3 (Agenda, Prazos e Meu Dia — **incluindo o motor de contagem em dias úteis**), Fase 4 (Documentos), Fase 5 (Financeiro), Fase 6 (Equipe, papéis e assentos) e Fase 7 (Billing do SaaS) |
| **Próxima fase** | **Fase 8 — Painel administrativo + Tickets** (ver [plano/plano-geral.md](plano/plano-geral.md)) |
| **Testes** | 551 PHP passando (Value Objects, semáforo, contagem de prazo, financeiro, exportação de dados, equipe e billing, unitários + integração) + 62 de front (Vitest) |
| **Qualidade** | Pint, TypeScript e build limpos; CI configurado no GitHub Actions |

O que já funciona: registro de conta criando escritório, login, multi-tenancy com isolamento provado por teste, auditoria append-only, logs estruturados, o módulo de Pessoas, o de Processos (cadastro com validação de CNJ, partes, andamentos, Hub), o de **Agenda/Prazos** (semáforo real na lista, home Meu Dia, agenda semanal, sino, e-mail diário em duas seções e a **contagem em dias úteis** do CPC 219 — feriados nacionais calculados, feriados do escritório configuráveis, recesso forense, prazo em dobro e o termo inicial do DJe), o de **Documentos** (upload com verificação de conteúdo real, armazenamento privado fora do webroot, download por rota autenticada, versões e modelos), o de **Financeiro** (honorários, custas e despesas parcelados sem perder centavo, status derivado, dashboard do mês, aba no Hub do processo, exportação CSV), a **exportação de dados do usuário** (LGPD, portabilidade — Configurações → Meus dados, ZIP completo com CSV/JSON/documentos por fila, restrito a admin), o de **Equipe** (cadastro de responsáveis sem acesso, convite por e-mail reaproveitando a redefinição de senha, promoção a usuário, troca de papel, desativação/reativação de acesso sem apagar histórico, trava de nunca ficar sem admin) e o de **Billing** (assinatura por assento via Asaas — Pix, boleto, cartão pelo checkout hospedado —, trial de 14 dias, webhooks idempotentes, tela "Plano e cobrança", piloto gratuito por `is_founding_partner`, tudo atrás da flag `BILLING_ENABLED`).

O que **não** existe ainda: painel admin e tickets. A navegação lateral mostra "Meu Dia", "Processos", "Agenda", "Financeiro", "Pessoas", "Documentos" e, na seção "Escritório", "Equipe" e "Plano e cobrança" — os demais itens entram conforme as fases.

**Para retomar o trabalho:** leia este índice, depois [plano/plano-geral.md](plano/plano-geral.md) na seção da Fase 8, e o `git log` para ver o que cada commit entregou.

## Comece por aqui

| Se você quer... | Leia |
|---|---|
| Entender o produto e o roteiro de fases | [plano/plano-geral.md](plano/plano-geral.md) |
| Rodar o projeto na sua máquina | [ambiente/desenvolvimento.md](ambiente/desenvolvimento.md) |
| **Validar se uma fase ficou pronta** | [testes/como-validar.md](testes/como-validar.md) |
| Entender como o código é organizado | [arquitetura/visao-geral.md](arquitetura/visao-geral.md) |

## Por assunto

### 📋 Plano
- [plano/plano-geral.md](plano/plano-geral.md) — o "plano de planos": as 11 fases, o que cada uma entrega e quando está pronta.
- [plano/fases/fase-02.md](plano/fases/fase-02.md) — plano detalhado da Fase 2 (Processos): decisões tomadas e por quê.
- [plano/fases/fase-03.md](plano/fases/fase-03.md) — plano detalhado da Fase 3 (Agenda, Prazos e Meu Dia).
- [plano/fases/fase-04.md](plano/fases/fase-04.md) — plano detalhado da Fase 4 (Documentos).
- [plano/fases/fase-05.md](plano/fases/fase-05.md) — plano detalhado da Fase 5 (Financeiro).
- [plano/fases/fase-06.md](plano/fases/fase-06.md) — plano detalhado da Fase 6 (Equipe, papéis e assentos).
- [plano/fases/fase-07.md](plano/fases/fase-07.md) — plano detalhado da Fase 7 (Billing do SaaS).

### 🏛 Arquitetura
- [arquitetura/visao-geral.md](arquitetura/visao-geral.md) — camadas (Controller → Action → Domínio → Infra), SOLID aplicado, ports & adapters, organização do frontend, performance.

### 🗄 Banco de dados
- [banco-de-dados/schema.md](banco-de-dados/schema.md) — schema completo de todas as tabelas, índices, política de FKs e estratégia de migrations.

### 🔒 Segurança
- [seguranca/seguranca-e-lgpd.md](seguranca/seguranca-e-lgpd.md) — validação de entrada, autorização em 3 camadas, os 4 canais de log, auditoria, LGPD, hardening HTTP.

### 🧪 Testes
- [testes/estrategia.md](testes/estrategia.md) — o que é teste unitário vs. integração aqui, o que todo endpoint novo precisa ter, dublês de serviços externos, CI.
- [testes/como-validar.md](testes/como-validar.md) — **guia para você conferir cada fase**: comandos automáticos, roteiro de aceite manual e prova de segurança.

### 🎨 Design
- [design/design-system.md](design/design-system.md) — tokens de cor e tipografia extraídos do redesign, decisões de produto embutidas, inventário das 14 telas mapeadas para as fases.

### ☁ Infraestrutura
- [infra/hospedagem-e-custos.md](infra/hospedagem-e-custos.md) — por que VPS e não hospedagem compartilhada, setup por estágio de crescimento, deploy, backups, gateway de pagamento, tabela de custos.

### 💻 Ambiente
- [ambiente/desenvolvimento.md](ambiente/desenvolvimento.md) — o que está instalado, comandos do dia a dia, bancos por ambiente.

### 📦 Módulos entregues
Documentação de cada parte do sistema já construída — o que existe, como funciona, como testar.

- [modulos/fundacao.md](modulos/fundacao.md) — multi-tenancy, auditoria, logs, autenticação. *(Fase 0)*
- [modulos/pessoas.md](modulos/pessoas.md) — clientes, partes contrárias, advogados e peritos; validação de CPF/CNPJ. *(Fase 1)*
- [modulos/processos.md](modulos/processos.md) — cadastro de processos, validação de CNJ, partes por papel, andamentos, Hub do processo. *(Fase 2)*
- [modulos/agenda-prazos.md](modulos/agenda-prazos.md) — calendar_events, semáforo real, Meu Dia, agenda semanal, sino, e-mail diário e contagem em dias úteis. *(Fase 3)*
- [modulos/documentos.md](modulos/documentos.md) — upload com MIME real, storage privado, download com Policy, versões e modelos. *(Fase 4)*
- [modulos/financeiro.md](modulos/financeiro.md) — VO Money, parcelamento sem perder centavo, status derivado, dashboard do mês, exportação CSV. *(Fase 5)*
- [modulos/exportacao-de-dados.md](modulos/exportacao-de-dados.md) — portabilidade LGPD: ZIP completo por fila, restrito a admin, 72h de validade. *(Fechamento pós-Fase 5)*
- [modulos/equipe.md](modulos/equipe.md) — responsável sem acesso vs. usuário com assento, convite por e-mail, papéis, trava do último admin. *(Fase 6)*
- [modulos/billing.md](modulos/billing.md) — assinatura por assento via Asaas, checkout hospedado, webhook idempotente, trial, tela Plano e cobrança. *(Fase 7)*

### 📐 Decisões (ADRs)
- [decisoes/001-semaforo-de-prazo-e-timezone.md](decisoes/001-semaforo-de-prazo-e-timezone.md) — semáforo derivado em runtime, fuso São Paulo explícito, `timestamp` vs `timestamptz`. *(Fase 3)*
- [decisoes/002-contagem-de-prazo-em-dias-uteis-pendente.md](decisoes/002-contagem-de-prazo-em-dias-uteis-pendente.md) — motor de dias úteis adiado; **resolvido pelo 003**. *(Fase 3)*
- [decisoes/003-motor-de-dias-uteis.md](decisoes/003-motor-de-dias-uteis.md) — feriados calculados vs. tabela vs. API, a direção assimétrica do erro, domínio puro, `date` como string. *(Fase 3, fechamento)*
- [decisoes/004-digest-em-duas-secoes.md](decisoes/004-digest-em-duas-secoes.md) — "Seus prazos" e "Do escritório" no mesmo e-mail; por que **não** filtrar por responsável. *(Fase 3, fechamento)*
- [decisoes/005-armazenamento-de-documentos.md](decisoes/005-armazenamento-de-documentos.md) — disco fora do webroot, nome aleatório, três camadas de validação de arquivo, versões em vez de sobrescrita. *(Fase 4)*
- [decisoes/006-backup-de-arquivos.md](decisoes/006-backup-de-arquivos.md) — restic sobre R2, banco e arquivos no mesmo repositório, retenção em camadas. *(Fechamento pós-Fase 4)*
- [decisoes/007-modelo-de-dados-financeiro.md](decisoes/007-modelo-de-dados-financeiro.md) — duas tabelas (entry + installment), status derivado, "em atraso" ignora o mês navegado. *(Fase 5)*
- [decisoes/008-exportacao-de-dados-do-usuario.md](decisoes/008-exportacao-de-dados-do-usuario.md) — fila em vez de síncrono, link autenticado em vez de URL assinada, 72h de validade, distinção do backup de infra. *(Fechamento pós-Fase 5)*
- [decisoes/009-convite-reaproveita-redefinicao-de-senha.md](decisoes/009-convite-reaproveita-redefinicao-de-senha.md) — convite por cima do broker de "esqueci minha senha" em vez de uma tabela própria, texto do e-mail escolhido por estado. *(Fase 6)*
- [decisoes/010-checkout-hospedado-asaas.md](decisoes/010-checkout-hospedado-asaas.md) — checkout hospedado (billingType UNDEFINED) em vez de capturar cartão direto, zero escopo de PCI. *(Fase 7)*

---

## Regra de manutenção

Toda fase concluída atualiza, no mesmo commit: o **módulo** correspondente em `modulos/`, o roteiro de aceite em `testes/como-validar.md`, e os testes (unitários e de integração). Documentação desatualizada é considerada bug.
