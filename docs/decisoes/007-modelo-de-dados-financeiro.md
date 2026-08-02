# ADR 007 — Modelo de dados do financeiro

*Fase 5. Status: **implementado**.*

## Contexto

O financeiro precisa representar honorários (contratuais, de êxito, mensais), custas e despesas, cada um podendo ser à vista ou parcelado, com data de vencimento por parcela e status que muda sozinho quando o dia vira. É o módulo de maior risco silencioso do sistema até aqui: um erro de prazo aparece na cara do advogado; um erro de centavo some no extrato e só é descoberto meses depois, numa reconciliação.

## Decisões

### 1. Duas tabelas: `financial_entries` (a obrigação) e `financial_installments` (todo dinheiro com vencimento)

`financial_entries` guarda o quê e o quanto: tipo, processo, cliente, descrição, total. `financial_installments` guarda **todo** dinheiro com data — inclusive o lançamento à vista, que é uma entrada com uma parcela só. Dashboard, contagem de atraso e exportação CSV escaneiam uma tabela só, sem precisar distinguir uma linha-mãe de uma linha-filha.

Descartado **uma tabela só com auto-referência** (`parent_id`): a entrada-mãe seria o contrato, as filhas as parcelas. Mais simples à primeira vista, mas toda soma no sistema precisaria de uma cláusula para não contar a mãe E as filhas ao mesmo tempo — o tipo de bug que passa despercebido em teste e aparece só com volume real de dados.

Descartado também **parcelamento calculado, sem linhas próprias** (`installments_count` + `first_due_date`, parcelas derivadas em runtime): mais barato de gravar, mas não sobra onde registrar que a parcela 2 foi paga com atraso, ou com um valor diferente do contratado (juros, desconto). O financeiro precisa desse registro desde o primeiro dia.

`financial_installments.workspace_id` é denormalizado (não vem só via `financial_entry_id`), mesmo motivo do `document_versions` da Fase 4: o dashboard mensal e a exportação leem centenas de parcelas por vez, e um join a mais por linha não vale a economia de uma coluna.

### 2. Status derivado em runtime, nunca gravado

`financial_installments` guarda só o fato: `paid_at` e `paid_amount_cents`. Aberto, pago e atrasado saem de comparar `due_date` com "hoje" em `America/Sao_Paulo`, exatamente o padrão do semáforo de prazo (ADR 001, Fase 3) via `PaymentStatusCalculator`.

Descartada uma **coluna `status` gravada**: exigiria um job diário virando `aberto` em `atrasado` à meia-noite — e se o job atrasar, falhar ou nunca rodar num fim de semana, o dashboard mostra R$ 0 em atraso com parcelas vencidas há uma semana. Status derivado nunca mente: no instante em que alguém abre a tela, o cálculo é feito com o relógio de agora.

Diferença deliberada em relação ao semáforo de prazo: lá, um prazo que vence **hoje** já é `danger` (vermelho) — perder um prazo fatal é catastrófico mesmo faltando horas. Aqui, uma parcela que vence hoje ainda é `aberto`, não `atrasado`: o dia não acabou, e o cliente tecnicamente ainda está em dia até a meia-noite. `PaymentStatusCalculator::statusFor()` só marca atrasado quando `due_date` é estritamente anterior a hoje.

### 3. "Em atraso" ignora o mês navegado

O dashboard do mês tem três números sobre dinheiro a receber: recebido, a receber e em atraso. Os dois primeiros respeitam o mês que o advogado está olhando — é a fotografia daquele mês. **Em atraso não**: soma toda parcela vencida e não paga, de qualquer mês. Uma parcela vencida em março continua sendo um problema em julho, e o card não pode escondê-la só porque o advogado trocou o mês na tela — seria o tipo de "conserto" que esconde exatamente o que mais precisa aparecer.

### 4. O centavo residual do parcelamento vai para as primeiras parcelas

`Money::allocate(int $parts)` divide pelo método do maior resto: quociente inteiro para todas, e o resto (sempre menor que o número de parcelas) distribuído um centavo por vez a partir da primeira. R$ 1,00 em 3× é sempre 34+33+33 — nunca 33+33+33 (que somaria R$ 0,99, um centavo perdido) nem 34+34+33 no lugar errado. A soma das parcelas é uma invariante testada exaustivamente: para todo total e todo número de parcelas, `array_sum(allocate($n)) === $total`, sem exceção.

## Consequência

- Dashboard, aba financeira do Hub e exportação CSV leem a mesma fonte de verdade (`financial_installments`), então nunca podem divergir entre si sobre quanto está em aberto ou atrasado.
- Nenhum job cron é necessário para o financeiro funcionar corretamente — o mesmo espírito de "sem infraestrutura extra para manter uma verdade que já pode ser calculada" do semáforo de prazo.
- Total e parcelamento não são editáveis após a criação (`UpdateFinancialEntry` só mexe em metadado) — uma decisão consciente para não ter que resolver "o que fazer com uma parcela já paga quando o total muda" nesta fase. Reabrir isso é assunto para quando houver demanda real dos pilotos.

## Fora de escopo, com motivo

- **Multi-moeda:** o produto é para escritórios brasileiros faturando em reais. Sem sinal de demanda real, adicionar `currency` a cada valor é complexidade paga antes da hora.
- **Juros e correção monetária automáticos:** `paid_amount_cents` já permite registrar um valor pago diferente do contratado (juros de mora incluído manualmente); calcular juros automaticamente é regra de negócio própria, melhor discutida com os advogados-piloto do que assumida agora.
- **Split de honorários entre sócios:** mencionado no plano geral como diferencial da Fase 10, depois de feedback real de escritórios com mais de um sócio.
