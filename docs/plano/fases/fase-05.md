# Fase 5 — Financeiro (plano detalhado)

Plano executado desta fase e as decisões tomadas, com o porquê. O que ficou construído está documentado em [modulos/financeiro.md](../../modulos/financeiro.md).

## Objetivo

Honorários (contratuais, de êxito, mensais), custas e despesas, com parcelamento, status derivado (aberto/pago/atrasado), dashboard do mês, aba financeira no Hub do processo e exportação CSV — tudo em VO `Money`, centavos, sem exceção.

O risco desta fase é diferente do das anteriores. Na Fase 3 o pior erro era perder prazo; aqui é **perder ou inventar um centavo** — um parcelamento que não soma exatamente o total, um arredondamento que só aparece depois de meses de uso, uma soma feita linha a linha em PHP que diverge silenciosamente da soma feita no banco. Por isso o desenho inteiro gira em torno de uma invariante testada exaustivamente: a soma das parcelas é **sempre** exatamente o total.

## Decisões

### 1. Duas tabelas: `financial_entries` (a obrigação) + `financial_installments` (todo dinheiro com data)
Mesmo o lançamento à vista é uma parcela de uma só — dashboard, atraso e CSV escaneiam **uma tabela só**, sem distinguir linha-mãe de linha-filha e sem risco de contar o mesmo dinheiro duas vezes. `workspace_id` denormalizado nas parcelas, mesmo motivo do `document_versions` da Fase 4. Descartados: uma tabela só com auto-referência (toda soma precisaria saber distinguir folha de mãe) e parcelamento calculado sem linhas próprias (não há onde gravar que a parcela 2 foi paga com atraso). Registrado no ADR [007](../../decisoes/007-modelo-de-dados-financeiro.md).

### 2. `Money::allocate` — o método do maior resto, não `total / N`
Divide, distribui o resto um centavo por parcela a partir da primeira. R$ 1,00 em 3× é sempre 34+33+33, nunca 33+33+33 = R$ 0,99. Testado por varredura de 1 a 60 parcelas sobre seis totais escolhidos para cair mal (zero, um centavo, primo grande), além dos casos nomeados.

### 3. Status derivado em runtime, nunca gravado
Mesmo padrão do semáforo de prazo (ADR 001, Fase 3): `PaymentStatusCalculator` deriva aberto/pago/atrasado de `due_date` + `paid_at`, comparados em `America/Sao_Paulo`. Sem job noturno, sem coluna que mente entre a meia-noite e a hora em que o cron roda. Diferença deliberada do semáforo de prazo: uma parcela que vence **hoje** ainda é "aberto", não "atrasado" — o dia não acabou.

### 4. "Em atraso" ignora o mês navegado; "recebido" e "a receber" não
Uma parcela vencida em março continua sendo problema em julho — o card nunca pode escondê-la só porque o advogado trocou de mês. Recebido e a receber, ao contrário, são a fotografia do mês em tela. `MonthlyFinancialSummary` faz os quatro números em quatro agregações (`sum()` no banco), nunca somando linha a linha em PHP.

### 5. Total e parcelamento não são editáveis depois de criados
`UpdateFinancialEntry` só mexe em tipo, descrição, processo e cliente. Reabrir o total de um lançamento com parcelas já pagas significaria re-parcelar dinheiro que já se moveu — lançamento errado é excluir e recriar, não editar.

### 6. CSV é rota autenticada e síncrona, nunca job
`streamDownload`, sem arquivo em disco. Job + arquivo temporário criaria um segundo caminho de download de arquivo privado — exatamente o risco que o ADR 005 (Fase 4) acabou de fechar. `FinancialEntryFilter` (`app/Queries/`) é compartilhado entre a tela e a exportação, para as duas nunca divergirem silenciosamente sobre o que "os mesmos filtros" significa. `CsvExport` neutraliza injeção de fórmula (célula começando com `=`, `+`, `-` ou `@`) e usa BOM UTF-8 + `;` — o Excel brasileiro embaralha acento e coluna sem os dois.

### 7. Papel: todos lançam, admin/advogado dá baixa, exclui e exporta
Mesmo espírito da `DocumentPolicy` — o assistente envia e renomeia um documento, mas não apaga; aqui, lança uma despesa ou custa, mas não declara que o cliente pagou nem apaga histórico financeiro.

## Entregue

- **Domínio:** VO `Money` (centavos, `allocate` pelo método do maior resto, `fromInput` aceitando vírgula/ponto/R$); enums `FinancialEntryType` (com `direction()` derivada), `FinancialDirection`, `PaymentStatus`; `PaymentStatusCalculator`.
- **Dados:** migrations `financial_entries` e `financial_installments`; models + factories.
- **Aplicação:** Actions `CreateFinancialEntry`, `UpdateFinancialEntry`, `DeleteFinancialEntry`, `RegisterPayment`, `UndoPayment`; `FinancialEntryPolicy`; FormRequests; `MonthlyFinancialSummary` e `FinancialEntryFilter` (`app/Queries/`); `CsvExport` (`app/Support/Financials/`).
- **HTTP:** `FinancialEntryController` (index, store, update, destroy, export), `FinancialInstallmentController` (registerPayment, undoPayment); `FinancialEntryResource`, `FinancialInstallmentResource`.
- **Front:** página Financeiro (cartões do mês, navegação de mês, filtros, exportar CSV), `MoneyInput` (convenção calculadora/POS — dígitos acumulam como centavos, sem brigar com o parse livre de vírgula/ponto), `EntryCard`, `EntryFormDialog`, `PaymentStatusBadge`; aba Financeiro no Hub do processo (`CaseFinancialsPanel`); item "Financeiro" na sidebar.
- **Testes:** 8 arquivos de feature/unit — Money (54 casos), enums, `PaymentStatusCalculator`, CRUD e autorização de lançamentos, resumo mensal, baixa/estorno, Hub, exportação CSV — com isolamento de tenant em cada endpoint. `MoneyInput` testado no Vitest (digitação, colar formatado, colar em centavos).

## Achados durante a validação

Rodar o app de verdade (`composer dev`), não só a suíte, revelou dois bugs que a suíte nunca exercitaria:

1. **`MassAssignmentException` latente** em três Actions pré-existentes (`StoreDocumentVersion`, `DuplicateTemplate`, `CreateLegalCase`) e na que eu tinha acabado de escrever (`CreateFinancialEntry`): todas passavam `workspace_id` explícito num `create()`, redundante com o preenchimento automático do `BelongsToWorkspace`. Com `Model::preventSilentlyDiscardingAttributes` ligado só em `local`/produção (`AppServiceProvider`), isso quebra fora do ambiente de testes — a suíte roda em `APP_ENV=testing`, onde essa checagem está desligada. Upload de documento, duplicar modelo e criar processo estavam quebrados em produção desde que essa configuração entrou.
2. **`documents.data` sempre `undefined`** na aba Documentos do Hub: uma coleção de Resource sobre uma `Collection` comum (não paginada) não ganha wrapper `"data"` ao atravessar o Inertia — só um paginator ganha. A listagem própria em `/documentos` nunca teve o problema porque usa paginação; o Hub, não.

Os dois corrigidos com teste de regressão, em commits próprios.

## Pronto quando (atingido)

O advogado lança um honorário parcelado sem perder centavo, vê os quatro números do mês batendo com a realidade, dá baixa numa parcela e o status muda sozinho, e exporta um CSV que abre certo no Excel. Nada disso é alcançável de outro escritório. `pint`, `npm run types`, `npm run build`, `npm run test:js` e `php artisan test` (429) verdes — mais o fluxo inteiro conferido via requisições HTTP reais contra o servidor local, não só a suíte.
