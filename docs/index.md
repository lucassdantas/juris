# Documentação do Juris — índice

Ponto de entrada da documentação. Cada assunto tem sua pasta; este arquivo diz **onde encontrar o quê**.

## 📍 Estado atual do projeto

*Atualizado em 24/07/2026.*

| | |
|---|---|
| **Fases concluídas** | Fase 0 (Fundação), Fase 1 (Pessoas) e Fase 2 (Processos) — todas testadas e commitadas |
| **Próxima fase** | **Fase 3 — Agenda, Prazos e "Meu Dia"** (ver [plano/plano-geral.md](plano/plano-geral.md)) |
| **Testes** | 144 passando (Value Objects unitários + integração) |
| **Qualidade** | Pint, TypeScript e build limpos; CI configurado no GitHub Actions |

O que já funciona: registro de conta criando escritório, login, multi-tenancy com isolamento provado por teste, auditoria append-only, logs estruturados, o módulo de Pessoas completo, e o módulo de Processos (cadastro manual com validação de CNJ, partes por papel, linha do tempo de andamentos, Hub do processo).

O que **não** existe ainda: agenda, prazos (o semáforo já está pronto na UI, mas sem dado real — ver [modulos/processos.md](modulos/processos.md)), financeiro, documentos, equipe, cobrança, painel admin e tickets. A navegação lateral mostra "Meu Dia", "Processos" e "Pessoas" — os demais itens entram conforme as fases.

**Para retomar o trabalho:** leia este índice, depois [plano/plano-geral.md](plano/plano-geral.md) na seção da Fase 3, e o `git log` para ver o que cada commit entregou.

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

### 📐 Decisões (ADRs)
- [decisoes/](decisoes/) — registro curto de decisões arquiteturais relevantes: contexto, decisão, consequência.

---

## Regra de manutenção

Toda fase concluída atualiza, no mesmo commit: o **módulo** correspondente em `modulos/`, o roteiro de aceite em `testes/como-validar.md`, e os testes (unitários e de integração). Documentação desatualizada é considerada bug.
