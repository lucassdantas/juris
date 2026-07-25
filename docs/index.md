# Documentação do Juris — índice

Ponto de entrada da documentação. Cada assunto tem sua pasta; este arquivo diz **onde encontrar o quê**.

## 📍 Estado atual do projeto

*Atualizado em 25/07/2026.*

| | |
|---|---|
| **Fases concluídas** | Fase 0 (Fundação), Fase 1 (Pessoas), Fase 2 (Processos) e Fase 3 (Agenda, Prazos e Meu Dia) — todas testadas e commitadas |
| **Próxima fase** | **Fase 4 — Documentos** (ver [plano/plano-geral.md](plano/plano-geral.md)) |
| **Testes** | 201 passando (Value Objects e cálculo de prazo unitários + integração) |
| **Qualidade** | Pint, TypeScript e build limpos; CI configurado no GitHub Actions |

O que já funciona: registro de conta criando escritório, login, multi-tenancy com isolamento provado por teste, auditoria append-only, logs estruturados, o módulo de Pessoas, o de Processos (cadastro com validação de CNJ, partes, andamentos, Hub) e o de **Agenda/Prazos**: semáforo de prazo real na lista, home Meu Dia, agenda semanal, sino de notificações e e-mail diário de prazos.

O que **não** existe ainda: financeiro, documentos, equipe, cobrança, painel admin e tickets. **Pendência conhecida:** a contagem de prazo em **dias úteis** (CPC 219, feriados, recesso forense) ficou para uma fase própria — a data do prazo é informada manualmente por enquanto (ver [decisoes/002](decisoes/002-contagem-de-prazo-em-dias-uteis-pendente.md)). A navegação lateral mostra "Meu Dia", "Processos", "Agenda" e "Pessoas" — os demais itens entram conforme as fases.

**Para retomar o trabalho:** leia este índice, depois [plano/plano-geral.md](plano/plano-geral.md) na seção da Fase 4, e o `git log` para ver o que cada commit entregou.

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
- [modulos/agenda-prazos.md](modulos/agenda-prazos.md) — calendar_events, semáforo real, Meu Dia, agenda semanal, sino e e-mail diário de prazos. *(Fase 3)*

### 📐 Decisões (ADRs)
- [decisoes/001-semaforo-de-prazo-e-timezone.md](decisoes/001-semaforo-de-prazo-e-timezone.md) — semáforo derivado em runtime, fuso São Paulo explícito, `timestamp` vs `timestamptz`. *(Fase 3)*
- [decisoes/002-contagem-de-prazo-em-dias-uteis-pendente.md](decisoes/002-contagem-de-prazo-em-dias-uteis-pendente.md) — **pendência**: motor de dias úteis adiado para fase própria. *(Fase 3)*

---

## Regra de manutenção

Toda fase concluída atualiza, no mesmo commit: o **módulo** correspondente em `modulos/`, o roteiro de aceite em `testes/como-validar.md`, e os testes (unitários e de integração). Documentação desatualizada é considerada bug.
