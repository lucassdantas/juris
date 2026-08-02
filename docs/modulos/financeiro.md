# Módulo: Financeiro (Fase 5)

Honorários (contratuais, de êxito, mensais), custas e despesas do escritório — à vista ou parcelados, com status que muda sozinho quando o dia vira, dashboard do mês, aba própria no Hub do processo e exportação CSV.

O risco desta fase não é perder prazo: é **perder ou inventar um centavo**. Todo o desenho gira em torno de uma invariante — a soma das parcelas de um lançamento é sempre, exatamente, o total.

## Dinheiro é sempre centavos, o VO `Money` é a única porta

`app/ValueObjects/Money.php`: inteiro em centavos, imutável, validado no construtor. `Money::fromInput()` aceita o que um advogado digita — "1.234,56", "1234,56", "R$ 1.234,56", um inteiro puro — decidindo qual separador é o decimal pela posição da última vírgula ou ponto. `Money::allocate(int $parts)` é o método que justifica o VO existir: divide pelo método do maior resto, distribuindo o centavo que sobra um a um a partir da primeira parcela. R$ 1,00 em 3× é sempre **34 + 33 + 33** — nunca 33+33+33, que somaria R$ 0,99 e perderia um centavo.

## Duas tabelas: a obrigação, e todo dinheiro com data

`financial_entries` é o quê e o quanto: tipo, processo (opcional), cliente (opcional), descrição, total. `financial_installments` é onde mora **todo** dinheiro com vencimento — até o lançamento à vista é uma parcela de uma só. Dashboard, contagem de atraso e exportação CSV escaneiam a segunda tabela, nunca precisando distinguir uma linha-mãe de uma linha-filha. O porquê está no [ADR 007](../decisoes/007-modelo-de-dados-financeiro.md).

`FinancialEntryType` (honorário contratual, de êxito, mensal, custas, despesa) deriva `direction()` do próprio tipo — todo tipo é entrada (`income`) menos despesa, que é saída (`expense`). Uma coluna a menos para dessincronizar.

## Status é derivado, nunca gravado

`PaymentStatusCalculator` decide aberto/pago/atrasado comparando `due_date` com "hoje" em `America/Sao_Paulo`, o mesmo padrão do semáforo de prazo da Fase 3 ([ADR 001](../decisoes/001-semaforo-de-prazo-e-timezone.md)). Nenhuma coluna de status, nenhum job noturno. Diferença deliberada em relação ao semáforo: uma parcela que vence **hoje** ainda é "aberto" — o dia não acabou.

## O dashboard do mês

Três dos quatro cartões navegam com o mês (‹ Hoje ›): **Recebido** (pago dentro do mês), **A receber** (em aberto, com vencimento no mês) e **Despesas do mês**. O quarto, **Em atraso**, ignora de propósito o mês navegado — soma tudo que está vencido e não pago, de qualquer época, porque uma parcela vencida em março continua sendo um problema em julho. `app/Queries/MonthlyFinancialSummary.php` calcula os quatro números em quatro agregações no banco, nunca somando linha a linha em PHP.

## `MoneyInput`: digita em reais, guarda em centavos

O único lugar do sistema onde dinheiro é digitado como texto. Em vez de reformatar a cada tecla (que brigaria com qualquer digitação livre de vírgula e ponto), segue a convenção de calculadora/POS: cada dígito entra como centavo, empurrando o valor para a esquerda — 1, 2, 3, 4, 5, 6 vira "R$ 1,23" → "R$ 12,34" → … → "R$ 1.234,56". É um componente totalmente controlado: o texto exibido é sempre exatamente `formatCentsAsCurrency(value)`, sem buffer local para se dessincronizar. Colar um valor já formatado ("R$ 1.234,56") passa por `parseCurrencyToCents`, o espelho em TypeScript de `Money::fromInput`; colar dígitos soltos é lido como já sendo centavos, igual a digitá-los.

## Exportação CSV

Rota autenticada e síncrona (`GET /financeiro/exportar`), streaming direto, sem arquivo em disco — um job aqui criaria um segundo caminho de download de arquivo privado, o mesmo risco que o [ADR 005](../decisoes/005-armazenamento-de-documentos.md) da Fase 4 já fechou. Os filtros são exatamente os da tela, compartilhados via `app/Queries/FinancialEntryFilter.php`, para tela e exportação nunca divergirem silenciosamente.

`app/Support/Financials/CsvExport.php` cuida de duas armadilhas do Excel brasileiro: BOM UTF-8 + separador `;` (sem isso, acento embaralha e cada linha vira uma coluna só, porque o Excel com localidade pt-BR espera `;` onde a vírgula já é separador decimal), e neutralização de injeção de fórmula — uma célula começando com `=`, `+`, `-` ou `@` ganha uma aspa simples na frente, para uma descrição maliciosa de lançamento não virar fórmula executável ao abrir o arquivo.

## Camadas

```
FinancialEntryController (index, store, update, destroy, export) ─┐
FinancialInstallmentController (registerPayment, undoPayment)    ─┼─→ Actions → FinancialEntry / FinancialInstallment
                                                                    │        ↑
   → Store/UpdateFinancialEntryRequest, RegisterPaymentRequest ────┘   MonthlyFinancialSummary / FinancialEntryFilter (app/Queries)
   ← FinancialEntryResource / FinancialInstallmentResource             CsvExport (app/Support/Financials)
```

## Autorização

Três camadas, como todo recurso novo:

1. Global scope do workspace — lançamento de outro escritório é **404**.
2. `FinancialEntryPolicy` — todos veem e lançam (cadastrar uma custa ou despesa é rotina de secretaria); **dar baixa, excluir e exportar exigem admin/advogado**, mesmo espírito da `DocumentPolicy` da Fase 4, onde o assistente envia e renomeia um documento mas não apaga.
3. Middleware `auth` + `verified`.

## Exclusão é arquivamento

Apagar um lançamento é soft delete, e leva as parcelas junto — deixá-las para trás as manteria "aberto" ou "atrasado" no dashboard para dinheiro que não significa mais nada. Mesmo espírito de apagar um documento ou arquivar um processo: histórico financeiro pode ser prova numa disputa de honorários.

## Telas

- **Financeiro** (sidebar) — cartões do mês, navegação de mês, filtros por tipo/situação/processo/cliente, lista de lançamentos com dar baixa/estornar, exportar CSV.
- **Hub do processo → aba Financeiro** — os lançamentos daquele processo, com total contratado/recebido/em aberto, e o lançamento já vem vinculado ao processo.

## Testes

| Arquivo | Prova |
|---|---|
| `tests/Unit/ValueObjects/MoneyTest.php` | `allocate` nunca perde nem inventa centavo (varredura de 1 a 60 parcelas sobre seis totais escolhidos para cair mal), `fromInput` com vírgula/ponto/milhar/R$, rejeição de negativo e de mais de duas casas |
| `tests/Unit/Enums/FinancialEntryTypeTest.php`, `PaymentStatusTest.php` | `direction()` correta por tipo, labels em pt-BR |
| `tests/Unit/Financials/PaymentStatusCalculatorTest.php` | fronteira do dia em São Paulo vs. UTC, parcela vencendo hoje é "aberto", pago sempre vence atrasado |
| `tests/Feature/Financials/FinancialEntryTest.php` | caso feliz com soma exata de centavos, validação, **isolamento de tenant**, auditoria |
| `tests/Feature/Financials/FinancialEntryAuthorizationTest.php` | isolamento, papel (assistente lança mas não exclui), soft delete leva as parcelas |
| `tests/Feature/Financials/FinancialEntryIndexTest.php` | listagem escopada ao mês navegado, filtros, **isolamento** |
| `tests/Feature/Financials/MonthlyFinancialSummaryTest.php` | os quatro números, "em atraso" ignorando o mês, **isolamento de tenant no agregado** |
| `tests/Feature/Financials/PaymentTest.php` | baixa com valor customizado (juros/desconto), estorno, status atrasado nascendo sozinho na virada do dia (`travelTo`), papel, auditoria |
| `tests/Feature/Financials/CaseHubFinancialsTest.php` | aba do Hub escopada ao processo, lançamento criado já vinculado, **isolamento** |
| `tests/Unit/Financials/CsvExportTest.php` | neutralização de fórmula, BOM, separador |
| `tests/Feature/Financials/FinancialExportTest.php` | conteúdo e filtros do CSV, **isolamento**, papel, injeção de fórmula neutralizada |

Como conferir na mão: [testes/como-validar.md](../testes/como-validar.md), seção Fase 5.

## O que ficou de fora, e por quê

- **Editar total e parcelamento depois de criado:** reabrir isso quando parcelas já podem estar pagas exigiria decidir o que fazer com o dinheiro que já se moveu. Por ora, lançamento errado é excluir e recriar.
- **Lista "todo atrasado, de qualquer mês":** o card "Em atraso" soma através dos meses de propósito (ADR 007), mas a listagem de lançamentos abaixo dele continua escopada ao mês navegado — encontrar o lançamento específico por trás de uma parcela atrasada de um mês anterior pode exigir trocar o filtro de situação e navegar até o mês certo. Reavaliar se os pilotos sentirem falta de uma visão "atrasados, sempre visível".
- **Juros e correção monetária automáticos:** `paid_amount_cents` já registra um valor pago diferente do contratado; calculá-lo automaticamente é regra própria, para discutir com uso real.
- **Multi-moeda e split de honorários entre sócios:** fora de escopo — ver ADR 007.
