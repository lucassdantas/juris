# Módulo: Exportação de dados do usuário (LGPD)

O escritório baixa uma cópia completa dos próprios dados a qualquer momento, sem pedir para ninguém — o direito de portabilidade da LGPD (art. 18, V). Configurações → Meus dados.

Diferente do backup de infraestrutura ([ADR 006](../decisoes/006-backup-de-arquivos.md)), que roda sozinho e protege o operador de um desastre: aqui é o próprio admin apertando um botão e vendo o resultado. O porquê de cada decisão está no [ADR 008](../decisoes/008-exportacao-de-dados-do-usuario.md).

## Fila, não a requisição

Gerar o arquivo lê todas as tabelas do workspace e copia todos os documentos — minutos num escritório real, não milissegundos. `BuildWorkspaceExport` roda como job (`ShouldQueue`, driver `database`): o pedido responde na hora com "Na fila", e o sino + e-mail avisam quando terminar. Mesmo padrão de "dispara e notifica depois" que o resumo diário de prazos da Fase 3 já usa.

## O que tem no arquivo

`app/Support/Exports/WorkspaceArchive.php` monta um ZIP com:

```
LEIA-ME.txt
dados/
  pessoas.csv       + .json
  processos.csv     + .json
  andamentos.csv    + .json
  agenda.csv        + .json
  financeiro.csv    + .json
  documentos.csv    + .json
documentos/
  {processo}/{arquivo}         — uma pasta por processo
  sem-processo/{arquivo}       — documentos avulsos
  modelos/{arquivo}            — modelos do escritório
```

O CSV é o que o advogado abre direto no Excel; o JSON é o mesmo conteúdo, completo, pensado para importar em outro sistema — os valores monetários, por exemplo, saem em centavos (`valor_centavos`), não formatados, porque este arquivo é para reimportar, não para ler na tela (diferença deliberada em relação à exportação CSV do financeiro, que formata para leitura humana). A pasta `documentos/` carrega os **bytes de verdade** de cada versão de cada documento — uma exportação que só lista "você tem 40 documentos" sem entregá-los não é portabilidade. Uma versão cujo arquivo já não existe no disco é pulada, não derruba a exportação inteira.

## A rota mais restrita do sistema

Um único arquivo aqui é o escritório inteiro, então a combinação de controles é mais apertada que a de qualquer outro recurso:

- `WorkspaceExportPolicy`: **só admin pede**, e **só quem pediu baixa** — nem outro admin do mesmo escritório.
- Disco próprio `exports`, fora do webroot, sem URL pública — mesmo desenho do [ADR 005](../decisoes/005-armazenamento-de-documentos.md) para documentos.
- `throttle:1,60` no pedido — uma exportação por hora.
- **72 horas de validade.** `php artisan exports:prune`, agendado de hora em hora, apaga o arquivo e a linha juntos quando expira.
- O e-mail de aviso leva um link para a rota autenticada, nunca o arquivo anexo nem uma URL assinada.

## Camadas

```
WorkspaceExportController (index, store, download)
   → WorkspaceExportPolicy (create/viewAny: admin; download: admin + autor)
   → BuildWorkspaceExport (job) → WorkspaceArchive (monta o ZIP)
                                 → WorkspaceExportReady (sino + e-mail)
exports:prune (scheduler, hourly) → apaga arquivo + linha expirados
```

## Telas

- **Configurações → Meus dados** — botão de solicitar, lista das últimas exportações com status (Na fila / Gerando / Pronta / Falhou), tamanho, prazo restante, e o link de download quando pronta. Atualiza sozinho a cada 5s enquanto há uma exportação em andamento.

## Testes

| Arquivo | Prova |
|---|---|
| `tests/Feature/Exports/WorkspaceExportTest.php` | ZIP completo com todas as tabelas e arquivos reais de documento, **isolamento de tenant no conteúdo do ZIP** (não só na listagem — o teste abre o arquivo e procura o dado do outro escritório), advogado/assistente recebem 403 ao pedir ou ver a página, um admin não baixa a exportação de outro admin do mesmo escritório (403) nem de outro escritório (404), exportação expirada nunca baixa, `exports:prune` apaga arquivo e linha e preserva as válidas, auditoria de pedido e download, throttle de uma por hora |

Como conferir na mão: [testes/como-validar.md](../testes/como-validar.md), seção "Exportação de dados".

## O que ficou de fora, e por quê

- **Exportação parcial** (um processo, um intervalo de datas): a portabilidade é sobre o todo; um recorte já existe de outra forma (aba Documentos do Hub, exportação CSV do financeiro).
- **Delegar a advogado/assistente:** mesmo espírito do `DocumentPolicy` levado ao extremo — se apagar um documento já é decisão de admin/advogado, baixar o escritório inteiro é só de admin.
- **Formato PDF consolidado:** CSV/JSON cobre reimportação em outro sistema, que é o objetivo aqui; um relatório para apresentar é outra necessidade.
