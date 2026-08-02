# ADR 008 — Exportação de dados pelo próprio usuário

*Fechamento pós-Fase 5. Status: **implementado**.*

## Contexto

O escritório precisa conseguir baixar tudo que é dele, a qualquer momento, sem pedir para ninguém — é o direito de portabilidade da LGPD (art. 18, V), e na prática a garantia de que ninguém fica preso ao Juris por não conseguir levar os próprios dados embora.

Isso é diferente do backup de infraestrutura do [ADR 006](006-backup-de-arquivos.md), embora os dois produzam algo parecido (um arquivo com os dados do escritório). O backup roda sozinho, protege *o operador* de um desastre, e o escritório nunca o vê. Esta exportação é um botão que o próprio admin aperta, vê o resultado, e baixa. Um não substitui o outro — nem em frequência, nem em quem acessa, nem no formato.

## Decisões

### 1. Fila, não síncrono

Gerar o arquivo significa ler todas as tabelas do workspace e copiar todos os arquivos de documentos — segundos no cenário de demonstração, minutos num escritório real com muitos processos e anos de documentos. Uma requisição HTTP síncrona estouraria o timeout do navegador ou travaria um worker do PHP-FPM por todo esse tempo. `BuildWorkspaceExport` roda como job (`ShouldQueue`, driver `database`, o mesmo já configurado): o pedido responde na hora com "na fila", e o sino + e-mail avisam quando o arquivo estiver pronto — mesmo padrão de "dispara e notifica depois" que o resumo diário de prazos já usa.

### 2. A rota de download é a mais perigosa do sistema — tratada com mais restrição que qualquer outra

Um único arquivo aqui é o escritório inteiro: todo cliente, todo processo, todo valor, todo documento. Por isso a combinação de controles é mais apertada que a de qualquer outro recurso do app:

- **Só admin pede** (`WorkspaceExportPolicy::create`), e **só quem pediu baixa** — nem outro admin do mesmo escritório, porque não há razão legítima para dois administradores compartilharem um link de download de uma cópia completa dos dados.
- **Disco próprio, fora do webroot**, sem URL pública — o mesmo desenho do [ADR 005](005-armazenamento-de-documentos.md) para documentos, porque este arquivo é, em qualquer medida razoável, mais sensível que um documento individual.
- **Um pedido por hora** (`throttle:1,60`): gerar o arquivo tem custo real de CPU e I/O, e não há cenário legítimo de precisar de duas cópias completas em minutos.
- O e-mail de aviso carrega **um link para a rota autenticada**, nunca o arquivo anexo nem uma URL assinada que dispense login — o ADR 005 já descartou URL assinada para documentos por vazar via encaminhamento e histórico de navegador; o argumento é ainda mais forte aqui.

### 3. 72 horas de validade, depois `exports:prune` apaga arquivo e linha juntos

Uma cópia completa do escritório parada em disco indefinidamente é passivo puro — quanto mais tempo existe, mais chances de vazar (backup do provedor, acesso indevido à VPS, o que for). 72 horas é folgado o suficiente para baixar mesmo pedindo numa sexta à noite, e curto o suficiente para o servidor não virar um depósito de cópias completas esperando para vazar. `exports:prune` roda de hora em hora — refazer a exportação depois é barato; guardar demais não é.

### 4. O ZIP inclui os arquivos de verdade, não só metadados

`dados/*.csv` (o que o advogado abre direto no Excel) e `dados/*.json` (completo, pensado para importar em outro sistema) cobrem pessoas, processos, andamentos, agenda, financeiro e documentos — mas a pasta `documentos/` carrega os **bytes reais** de cada versão de cada documento, organizados por processo. Uma exportação que lista "você tem 40 documentos" sem entregá-los não é portabilidade — é um inventário. Uma versão cujo arquivo já não existe no disco (uma inconsistência que a exportação não causou e não pode consertar) é pulada, não derruba a exportação inteira.

## Consequência

- O escritório nunca depende de pedir para você (o operador) uma cópia dos próprios dados — o botão está em Configurações → Meus dados.
- A rota de download mais sensível do sistema tem a combinação mais restrita de controles do app: Policy dupla (papel + autoria), throttle, expiração e disco isolado.
- Custo de servidor previsível: no máximo uma geração por hora por escritório, e nenhum arquivo sobrevive além de 72 horas.

## Fora de escopo, com motivo

- **Exportação parcial** (só um processo, só um intervalo de datas): a portabilidade da LGPD é sobre o todo; um recorte por processo já existe de outra forma — a aba Documentos do Hub e a exportação CSV do financeiro (Fase 5) cobrem o caso de uso "preciso só disto aqui".
- **Formato PDF consolidado**: CSV/JSON cobre reimportação em outro sistema, que é o objetivo declarado. Um relatório em PDF é produto de outra necessidade (apresentar, não migrar), fora de escopo aqui.
- **Delegar a outros papéis**: mesmo raciocínio do `DocumentPolicy` levado ao extremo — se apagar um documento já é decisão de admin/advogado, baixar o escritório inteiro é decisão só de admin.
