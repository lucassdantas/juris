# ADR 001 — Semáforo de prazo: derivado em runtime, no fuso de São Paulo

*Fase 3.*

## Contexto

O produto exige um semáforo de prazo idêntico em todo o sistema (vermelho vencido/hoje · âmbar ≤7d · verde). Num sistema jurídico, prazo perdido é o pior erro possível — o cálculo tem que ser inequívoco. Duas armadilhas: (a) armazenar o estado, que envelhece sozinho; (b) o fuso — o Brasil usa `America/Sao_Paulo`, e um cálculo baseado em UTC pode classificar errado um prazo que vence às 23:59.

## Decisão

1. **O estado nunca é armazenado.** É derivado em runtime por `DeadlineStatusCalculator::stateFor(startsAt, completedAt, now)` a partir de `starts_at` + `completed_at`. Um evento cumprido não é prazo pendente.

2. **O fuso é explícito na camada de domínio.** A constante `LegalTime::TIMEZONE = 'America/Sao_Paulo'` é usada diretamente; o cálculo não confia em `config('app.timezone')`. As fronteiras de "hoje" e das janelas são dias de calendário em SP.

3. **As colunas de horário são `timestamp` (naïve), não `timestamptz`.** A config do Postgres deste projeto não fixa o timezone de sessão, então `timestamptz` se comportaria diferente entre SQLite (dev/CI local) e Postgres (CI/prod). Com `timestamp` naïve o instante faz round-trip idêntico nos dois (parede-relógio de SP, pois `APP_TIMEZONE=SP`) e o domínio converte o fuso explicitamente. Não há SQL vendor-specific.

4. **`next_deadline` do processo = prazo fatal + audiência** (não cumpridos), o de menor `starts_at`. Assim um prazo vencido não cumprido — o mais crítico — é sempre o exibido.

## Consequência

- O semáforo é sempre coerente com o relógio; não há job para "recolorir".
- O caso de fronteira (23:59 SP vs. meia-noite UTC) é provado em `DeadlineStatusCalculatorTest` e não pode regredir.
- Se um dia for preciso suportar prazos em outro fuso (escritório fora do Brasil), a constante vira configuração — mas o contrato "domínio é dono do fuso" permanece.
