# ADR 002 — Contagem de prazo em dias úteis: adiada

*Fase 3. Status: **RESOLVIDO** pelo [ADR 003](003-motor-de-dias-uteis.md) — o motor foi implementado no fechamento da Fase 3. Este registro fica como histórico da decisão de adiar.*

## Contexto

O CPC (art. 219) manda contar prazos processuais **em dias úteis**: pulam-se sábados, domingos, feriados (nacionais, estaduais e municipais) e o **recesso forense** de 20 de dezembro a 20 de janeiro. Além disso há regras de prazo em dobro, suspensões e a distinção entre prazo processual e prazo material. Um motor que calcule "o prazo de N dias úteis a partir da intimação em X" é útil, mas é grande e sensível — errar a tabela de feriados ou o recesso produziria datas erradas, o pior erro possível aqui.

## Decisão

**Não** implementar a contagem em dias úteis na Fase 3. Nesta fase o advogado **informa a data do prazo manualmente** ao criar o `calendar_event`. O que a Fase 3 calcula e testa exaustivamente é o **semáforo** (vencido/hoje/≤7d/em dia, com fronteira de dia em `America/Sao_Paulo`), não a contagem processual.

A contagem em dias úteis vira uma **fase própria**, com:
- tabela de feriados (nacionais no mínimo; estaduais/municipais configuráveis por workspace);
- recesso forense (20/dez–20/jan);
- helper "prazo de N dias úteis a partir de X" no formulário de evento;
- testes unitários exaustivos (viradas de ano, feriado móvel, recesso, prazo em dobro).

## Consequência

- O produto já é útil sem o motor: o advogado lança a data que calculou e o Juris cuida do semáforo, dos avisos e da agenda.
- Esta pendência está sinalizada no índice ([docs/index.md](../index.md)) e no módulo ([modulos/agenda-prazos.md](../modulos/agenda-prazos.md)) para não se perder.
- Quando implementada, o cálculo alimenta o mesmo `starts_at` — nada no semáforo ou na agenda muda.

## Desfecho

Implementado no fechamento da Fase 3, exatamente com o escopo previsto acima (feriados nacionais + estaduais/municipais por workspace, recesso, prazo em dobro, helper no formulário, testes unitários exaustivos) e mais o termo inicial do DJe. Ver [ADR 003](003-motor-de-dias-uteis.md). A previsão de que "nada no semáforo ou na agenda muda" se confirmou.
