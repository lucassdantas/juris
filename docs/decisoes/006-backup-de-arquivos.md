# ADR 006 — Backup de banco e arquivos

*Fechamento de pendências, pós-Fase 4. Status: **implementado** (script), **planejado** (execução em produção, que só existe quando houver VPS).*

## Contexto

Até a Fase 4 o único dado com estado era o banco — e `docs/infra/hospedagem-e-custos.md` já previa dump diário do Postgres. Desde a Fase 4 existe `storage/app/private/documents`: contratos, procurações, petições. Perder um documento de cliente é irreversível, e diferente de uma linha de banco corrompida, não há "recalcular" — o arquivo original não existe em nenhum outro lugar do sistema.

Este ADR cobre **backup de infraestrutura** (o que protege *você*, operador, de um desastre — disco corrompido, exclusão acidental, ransomware). É diferente da **exportação de dados pelo usuário** (ADR 008), que é o escritório baixando os próprios dados por autoatendimento — as dis­tin­ções de acesso, formato e frequência entre as duas são propositalmente diferentes, e uma não substitui a outra.

## Decisões

### 1. restic sobre Cloudflare R2

`restic` faz backup incremental deduplicado, com criptografia ponta a ponta antes de qualquer byte sair da VPS. Depois do primeiro snapshot completo, cada execução diária só transmite o que mudou — o custo não cresce linearmente com o tamanho do storage acumulado, o que importa porque documentos só crescem (a Fase 4 decidiu por soft delete, então nada é apagado de verdade).

Descartado **`tar` completo diário**: reenvia todo o conteúdo todo dia, então o custo de transferência cresce com o tamanho total do storage, não com o que mudou — 5 GB hoje vira 5 GB/dia de upload, 50 GB depois vira 50 GB/dia, todo dia, mesmo sem nada de novo.

Descartado **`rclone sync`** (espelho simples): um `sync` propaga exclusões — apagar (ou um ransomware criptografar) o storage de produção apaga também o espelho na próxima sincronização. `restic` mantém snapshots imutáveis e independentes; um desastre na origem nunca alcança os snapshots já gravados.

Cloudflare R2 pela ausência de custo de saída (egress) e pelo free tier de 10 GB, suficiente para o estágio de pilotos gratuitos de `docs/infra/hospedagem-e-custos.md`.

### 2. Banco e arquivos no mesmo repositório restic, na mesma execução

`pg_dump` e a pasta de documentos são gravados como snapshots do mesmo repositório restic, na mesma janela de execução. Um documento cuja linha não existe mais no banco restaurado é lixo; uma linha de `documents` sem o arquivo correspondente é uma referência quebrada. Repositórios separados (ou horários diferentes) permitiriam que um restore trouxesse o banco de terça e os arquivos de segunda — inconsistência silenciosa, descoberta só quando um cliente pedir exatamente o documento que ficou de fora.

### 3. Retenção por camadas, com poda e verificação

`--keep-daily 30 --keep-weekly 8 --keep-monthly 6`, seguido de `restic forget --prune` para liberar o espaço dos snapshots descartados, e `restic check --read-data-subset=5%` a cada execução — lê uma amostra dos dados já armazenados para pegar corrupção silenciosa de disco/rede antes que ela apareça só na hora do restore, que é a pior hora possível para descobrir.

### 4. Credenciais fora do repositório, script idempotente

`deploy/backup.sh` lê `RESTIC_REPOSITORY`, `RESTIC_PASSWORD` e as credenciais do R2 de variáveis de ambiente (o `.env` do servidor, nunca commitado). Rodar o script duas vezes no mesmo dia não duplica trabalho nem corrompe o repositório — `restic backup` é idempotente por natureza (compara contra o snapshot anterior via chunking de conteúdo).

## Consequência

- Um desastre na VPS (disco morto, exclusão acidental, ransomware) tem um caminho de recuperação testado, não uma esperança de que "deve ter backup em algum lugar".
- Custo cresce devagar: só bytes novos sobem, e o free tier de 10 GB do R2 cobre o estágio de pilotos por bastante tempo.
- O simulado de restore é obrigação mensal, não boa intenção — entra no roteiro de aceite (`docs/testes/como-validar.md`) e em `docs/infra/hospedagem-e-custos.md`, não só neste ADR.
- O script existe e é versionado desde já, mesmo sem VPS em produção ainda — nasce testável em dev, para não virar dívida técnica no dia do primeiro deploy.

## Fora de escopo, com motivo

- **Backup contínuo/replicação síncrona:** exige infraestrutura (réplica de banco, storage distribuído) que não se justifica no estágio de pilotos gratuitos. Diário é suficiente para o volume e a criticidade atuais; reavaliar na Fase 7 em diante, com pagantes.
- **Backup off-site em segundo provedor:** um único object storage (R2) com versionamento e object lock já cobre o risco realista deste estágio. Multi-provedor é custo e complexidade para um cenário de desastre correlacionado (ambos provedores fora do ar) que é extremamente improvável comparado aos riscos reais (erro humano, disco da VPS).
