# Como validar cada etapa

Guia prático para você conferir, com as próprias mãos, se uma fase entregou o que prometeu. São três níveis: o automático (rápido, pega regressão), o manual (você usando o sistema) e o de segurança (o que mais importa num sistema jurídico).

## Nível 1 — Verificação automática (30 segundos)

Rode os cinco comandos abaixo. **Se algum falhar, a fase não está pronta** — pode me cobrar.

```bash
vendor/bin/pint --test   # formatação do PHP: deve dizer "PASS"
npm run types            # TypeScript: não pode imprimir NENHUM erro
npm run test:js          # componentes de front com lógica (Vitest): "Tests N passed"
npm run build            # build de produção: deve terminar com "built in ..."
php artisan test         # testes: deve terminar com "Tests: N passed" e nada em vermelho
```

No Windows, prefixe o PATH conforme [ambiente/desenvolvimento.md](../ambiente/desenvolvimento.md).

**Contagem atual esperada: 551 testes PHP passando** (Fases 0 a 7 + exportação de dados do usuário) **+ 62 testes de front (Vitest)**.

O número de testes só cresce entre fases. Se ele diminuir, algo foi apagado — pergunte.

## Nível 2 — Validação manual (você usando)

```bash
composer dev    # sobe servidor + vite + fila; abra http://localhost:8000
```

Cada fase tem, abaixo, um **roteiro de aceite**: uma lista de passos com o resultado esperado. Faça na ordem. Se um passo não bater com o descrito, é bug — me avise citando o número do passo.

Use também o seeder de desenvolvimento para ter dados realistas na tela:

```bash
php artisan migrate:fresh --seed    # recria o banco com o cenário de demonstração
```

Login do cenário: `marina@costalemos.adv.br` / senha `password`.

## Nível 3 — Prova de segurança (o teste que eu não posso deixar passar)

Em todo recurso novo, o mesmo roteiro vale:

1. **Isolamento de escritório.** Crie uma segunda conta (outro e-mail), cadastre um dado nela, copie o link do recurso (ex.: `/pessoas/uuid-aqui`). Faça logout, entre na primeira conta e cole o link. **Você tem que ver "404"** — nunca o dado do outro escritório.
2. **Validação de entrada.** Tente salvar um formulário com dados inválidos (CPF `111.111.111-11`, campos vazios, valor negativo). O sistema tem que recusar com mensagem clara em português, e **nada** pode ser gravado.
3. **Auditoria.** Depois de editar algo, rode `php artisan tinker` e execute `App\Models\AuditLog::latest()->first()->toArray()`. Você deve ver quem alterou, o quê, e os valores antes/depois — sem nenhuma senha.

## Nível 4 — Simulado de restore (mensal, só em produção)

O ponto do backup não é ele rodar — é ele **voltar**. Faça isso uma vez por mês, sempre num ambiente separado (nunca restaure por cima da produção):

1. `restic snapshots` no repositório de produção: confirme que existe um snapshot de banco (`tag:db`) e um de documentos (`tag:documents`) recentes — no máximo de ontem.
2. `restic restore latest --target /tmp/restore-teste` numa VPS de teste ou máquina separada.
3. Restaure o dump do Postgres restaurado (`postgres-*.sql`) num banco vazio e confirme que abre e que `SELECT count(*) FROM documents;` bate com o esperado.
4. Abra um dos arquivos restaurados em `storage/app/private/documents` e confirme que o conteúdo é o documento de verdade, não um arquivo vazio ou truncado.
5. Apague o ambiente de teste. Se qualquer passo falhar, **é uma pendência crítica** — um backup que não restaura não é um backup, ver [ADR 006](../decisoes/006-backup-de-arquivos.md).

---

# Roteiros de aceite por fase

## Fase 0 — Fundação ✅

1. Acesse `/register`. O formulário está em português e tem o campo "Nome do escritório (opcional)".
2. Cadastre-se. Você cai no painel logado.
3. Rode `php artisan tinker` → `App\Models\User::latest()->first()->workspace->name`. Deve mostrar o nome do escritório que você digitou (ou "Escritório de {seu nome}" se deixou em branco).
4. A interface usa fundo em papel quente, verde-tinta e o logo "Juris." com o ponto dourado.
5. Rode `App\Models\AuditLog::count()` no tinker: deve ser maior que zero (a criação do workspace foi auditada).

## Fase 1 — Pessoas

Rode antes `php artisan migrate:fresh --seed` e entre com `marina@costalemos.adv.br` / `password`.

1. No menu lateral, abra **Pessoas**. A lista mostra as 7 pessoas do cenário (Delta, M. Ribeiro, Iguaçu, Ricardo Fontes…), com CPF/CNPJ formatado em fonte monoespaçada.
2. Busque por `Delta` — sobra só a Construtora Delta. Busque pelos primeiros dígitos do CNPJ dela, **com e sem pontuação**: encontra nos dois casos.
3. Clique **Nova pessoa**. O modal abre com o seletor "Pessoa física / Pessoa jurídica".
4. Em **Pessoa física**, digite o CPF `111.111.111-11` e salve. O sistema **recusa** com "Informe um CPF válido" e nada é gravado.
5. Troque para um CPF válido (gerador online serve) e salve. A pessoa aparece na lista com o documento formatado.
6. Reabra o modal e tente cadastrar outra pessoa com **esse mesmo CPF**. Recusa: "Já existe uma pessoa com este documento neste escritório."
7. Em **Pessoa jurídica**, digite um CNPJ real e clique **"Preencher pela Receita"**. Razão social, nome fantasia e contato vêm preenchidos da base pública. Sem internet, o botão apenas avisa que não encontrou — o formulário continua utilizável.
8. Ainda em Pessoa jurídica, cole um **CPF** no campo de documento e salve: recusa, porque documento tem que casar com o tipo.
9. Clique **Ver ficha** numa pessoa, altere o nome e salve. Confira a auditoria pelo Nível 3, passo 3 — deve aparecer `person.updated` com o nome antes e depois.
10. Faça o teste de isolamento (Nível 3, passo 1) com o link de uma pessoa.

## Fase 2 — Processos e Hub do Processo

Rode antes `php artisan migrate:fresh --seed` e entre com `marina@costalemos.adv.br` / `password`.

1. No menu lateral, abra **Processos**. A lista mostra 3 processos do cenário (Delta, M. Ribeiro, Iguaçu), com o número CNJ em fonte monoespaçada e badges de área/fase/status.
2. O processo da Iguaçu aparece como **pré-processual** — sem número CNJ.
3. Toda linha mostra "— sem prazo" no lugar do semáforo: é esperado, o dado de prazo só chega na Fase 3.
4. Abra o painel de **filtros** e filtre por área "Trabalhista": sobra só o caso M. Ribeiro.
5. Busque por `Delta` — sobra só o caso da Construtora Delta. Busque pelos primeiros dígitos do CNJ dele, **com e sem pontuação**: encontra nos dois casos.
6. Clique **Novo processo**. Digite um número CNJ com dígito verificador errado e salve: o sistema **recusa** com "Informe um número CNJ válido" e nada é gravado.
7. Corrija para um CNJ válido (o gerador do `LegalCaseFactory::fakeCnj()` ou qualquer processo real serve), escolha um cliente e salve. O processo aparece na lista com o CNJ formatado.
8. Abra o **Hub** do caso Delta. A aba **Visão geral** mostra área, fase e valor da causa em mono. A aba **Partes** mostra o cliente (Delta) e a parte contrária cadastrada no cenário; vincule uma nova pessoa com um papel e confirme que ela aparece na lista. A aba **Andamentos** mostra a linha do tempo do cenário; registre um andamento novo e confirme que aparece no topo.
9. Tente registrar um andamento com data futura: o sistema recusa com "A data do andamento não pode ser futura."
10. Clique **Arquivar** no Hub: o processo sai da lista ativa. Confira que os dados de partes e andamentos continuam intactos (`LegalCase::withTrashed()`).
11. Faça o teste de isolamento (Nível 3, passo 1) com o link de um processo, e confirme que tentar vincular parte/andamento a um processo de outro escritório também devolve 404.

## Fase 3 — Agenda, Prazos e "Meu Dia"

Rode antes `php artisan migrate:fresh --seed` (peça ao dev; nunca rode sozinho no banco dele) e entre com `marina@costalemos.adv.br` / `password`.

1. Abra **Processos**. Agora o semáforo mostra os **três estados** com dado real: o caso da **M. Ribeiro** em **vermelho** (tem prazo vencido), a **Iguaçu** em **âmbar** (prazo em ~5 dias) e a **Delta** em **verde** (só uma audiência a mais de uma semana). Nenhum mais diz "— sem prazo".
2. No menu lateral, abra **Meu Dia**. Os contadores mostram *prazos vencidos*, *vencem hoje* e *audiências na semana*. A coluna **Prazos** lista o vencido (M. Ribeiro), o que vence hoje (Contestação) e os próximos 7 dias. A **Agenda de hoje** mostra os compromissos do dia.
3. Clique no **sino** (topo direito): há um resumo com os prazos vencidos/de hoje. Clique **Marcar todas como lidas** — o contador zera.
4. Abra **Agenda** no menu. A semana aparece de segunda a domingo; o dia de hoje vem destacado. Navegue com **‹**, **Hoje** e **›**.
5. Clique **Novo compromisso**. Escolha **Prazo fatal**, dê um título, uma data futura e **não** informe hora; salve. Reabra o evento: o horário ficou **23:59** (prazo fatal vale até o fim do dia).
6. Tente salvar um evento com **término antes do início** (hora fim menor que a de início): o sistema **recusa** com "O término não pode ser antes do início."
7. Num prazo qualquer, clique o **✓** (cumprir): a cor do semáforo some e ele fica "Cumprido". Clique **↺** (reabrir): a cor volta.
8. Abra o **Hub** de um processo → aba **Agenda & prazos**. Adicione um compromisso ali; ele já vem vinculado ao processo. No topo do Hub, o semáforo reflete o próximo prazo do caso.
9. **Prova do fuso (opcional, dev):** em `php artisan tinker`, `App\Support\Deadlines\DeadlineStatusCalculator::stateFor(\Carbon\CarbonImmutable::parse('2026-07-25 23:59:59','America/Sao_Paulo'), null, \Carbon\CarbonImmutable::parse('2026-07-25 22:00','America/Sao_Paulo'))->value` deve ser `danger` (vence hoje), mesmo que em UTC já seja o dia seguinte.
10. **E-mail diário:** `php artisan deadlines:send-digest` envia o resumo. Sem SMTP no dev, ele cai no log (`storage/logs/laravel.log`) — confira que só quem tem prazo vencido/de hoje recebe.
11. Faça o teste de isolamento (Nível 3, passo 1) com o link... na verdade eventos não têm URL própria: crie um evento numa segunda conta e confirme, pela primeira conta, que ele **não** aparece na agenda nem no Meu Dia, e que o semáforo de um processo do outro escritório nunca vaza.

## Fase 3 (fechamento) — Contagem de prazo em dias úteis

O advogado deixa de calcular a data na mão. Use as datas abaixo: elas foram conferidas no calendário real e os números **têm** que bater.

1. Abra **Configurações → Feriados** (menu do usuário → Configurações). A lista de **feriados nacionais** do ano aparece pronta, com os móveis — em 2026: Carnaval 16 e 17/02, Cinzas 18/02, Sexta-feira Santa 03/04, Corpus Christi 04/06. Você não cadastrou nenhum deles.
2. Troque o **ano** para 2027: as datas móveis mudam sozinhas (Carnaval cai em 08 e 09/02). É cálculo, não tabela.
3. Clique **Novo compromisso** → tipo **Prazo fatal** → *"Não sei a data — calcular em dias úteis"*.
4. Escolha **Intimação / publicação**, data **06/03/2026**, prazo **15** dias úteis, **sem** dobro → **Calcular**. Deve dar **sexta, 27 de março de 2026**, com início da contagem em 09/03. Abra "dias pulados": só sábados e domingos.
5. Troque para **Disponibilização no DJe**, mesma data e prazo → agora dá **segunda, 30 de março de 2026**, mostrando publicação em 09/03 e início em 10/03. É o dia útil a mais do art. 224 §2º — o detalhe que mais faz perder prazo na conta manual.
6. Marque **prazo em dobro** no modo intimação → **20 de abril de 2026** (30 dias úteis, pulando a Sexta-feira Santa).
7. Clique **Usar esta data**: o campo Data do formulário é preenchido. Confirme que você ainda consegue **trocar a data na mão** — o cálculo é sugestão, nunca imposição. Salve e veja o prazo na agenda com o semáforo normal.
8. **Recesso forense:** calcule 15 dias úteis a partir de **15/12/2026** → tem que cair em **05/02/2027**. Nos dias pulados aparece o recesso (CPC art. 220), que engole de 20/12 a 20/01.
9. **Feriado do escritório:** em Configurações → Feriados, cadastre **16/03/2026**, "Aniversário da cidade", abrangência Municipal. Volte ao cálculo e peça **6** dias úteis a partir de 06/03/2026: dá **17/03** (sem o feriado daria 16/03), e o feriado aparece na lista de dias pulados com o nome que você deu.
10. Tente cadastrar um feriado em **21/04/2026**: recusa, porque já é Tiradentes e o sistema já considera. Tente cadastrar dois feriados na mesma data: recusa também.
11. **Isolamento:** na segunda conta, repita o passo 9 sem cadastrar nada — o resultado tem que ser **16/03**, ignorando o feriado do outro escritório. Cadastre um feriado lá e confirme que ele não aparece na lista da primeira conta.
12. **Papel:** entre com um usuário **assistente** (`role = assistant`). Ele **vê** a tela de Feriados, mas sem o formulário de cadastro e sem o botão de remover — mudar o que é dia útil move todos os prazos do escritório.
13. **Auditoria:** depois de cadastrar e remover um feriado, confira pelo Nível 3, passo 3 — devem existir `holiday.created` e `holiday.deleted`.

## Fase 3 (fechamento) — Digest diário em duas seções

14. Crie dois prazos vencidos no mesmo escritório: um **atribuído a você** (campo Responsável do compromisso) e outro sem responsável.
15. Rode `php artisan deadlines:send-digest` e abra `storage/logs/laravel.log` (em dev o e-mail cai no log). O corpo tem **"Seus prazos"** com o primeiro e **"Também no escritório"** com o segundo — e os dois estão lá: a separação organiza, não filtra.
16. Clique no **sino**: os prazos seus aparecem no topo, em destaque; os do escritório continuam listados abaixo.
17. Com um segundo usuário no mesmo escritório, rode o comando de novo: ele recebe **os mesmos dois prazos**, com o seu na seção do escritório. Nenhum prazo pode sumir do radar de ninguém — é o ponto inteiro da decisão ([ADR 004](../decisoes/004-digest-em-duas-secoes.md)).

## Fase 4 — Documentos

1. No menu lateral aparece **Documentos**. Abra: a aba **Recentes** já mostra o contrato, a procuração e a petição do cenário (o contrato da Delta com **2 versões**); a aba **Modelos** mostra os dois modelos padrão do escritório.
2. Clique **Enviar documento**, escolha um PDF, vincule a um processo e salve. Ele aparece na lista com o nome do arquivo, o tamanho e o processo.
3. Clique o ícone de **download**. O arquivo baixa **com o nome original** que você escolheu — mesmo que na tela ele tenha outro título.
4. **Prova do armazenamento:** abra `storage/app/private/documents` no explorador de arquivos. O arquivo está numa pasta de UUIDs, com **nome aleatório** — o nome que você enviou não aparece em lugar nenhum do disco. Essa pasta está fora do webroot: não existe URL pública para ele.
5. **O teste que mais importa.** Pegue um `.exe` qualquer (ou qualquer programa), **renomeie para `contrato.pdf`** e tente enviar. O sistema **recusa**: "O conteúdo do arquivo não corresponde à extensão informada." Nada é gravado. Repita com um arquivo de texto contendo `<?php system($_GET['cmd']); ?>` renomeado para `.pdf` — mesma recusa.
6. Tente enviar um `.zip`: recusado, não está na lista de tipos aceitos (não dá para inspecionar o que vem dentro de um compactado).
7. Tente enviar algo com mais de 20 MB: recusado por tamanho.
8. **Versões:** no documento enviado, clique **Versões** e envie um arquivo diferente. Ele vira **v2**. Baixe a **v1** pela mesma janela: o conteúdo antigo continua lá, intacto. Baixar o documento pelo botão principal traz a **v2** — "o documento" é sempre a versão mais recente.
9. **Modelos:** envie um documento marcando **"Guardar como modelo"**. Ele some da aba Recentes e aparece em **Modelos**. Clique **Usar modelo**, escolha um processo: você é levado ao Hub do processo e a cópia está lá, como v1. Volte em Modelos — o original continua intacto (o arquivo foi copiado, não movido nem compartilhado).
10. **Hub do processo → aba Documentos:** os arquivos daquele processo aparecem ali, e o envio já vem vinculado ao processo.
11. **Papel:** entre como **assistente**. Ele envia e renomeia documentos, mas ao tentar remover recebe **403** — apagar o registro de uma prova é decisão de advogado.
12. **Exclusão é arquivamento:** como advogado, remova um documento. Ele sai da lista, mas em `php artisan tinker` → `App\Models\Document::withTrashed()->count()` ele ainda está lá, e o arquivo continua no disco.
13. **Isolamento (Nível 3, passo 1):** copie o link de download de um documento (`/documentos/uuid/download`). Faça logout, entre na segunda conta e cole. Você tem que ver **404** — nunca o arquivo. Confirme também que o documento do outro escritório não aparece na listagem nem no filtro por processo.
14. **Auditoria:** pelo Nível 3, passo 3, confira `document.created`, `document_version.created` e `document.deleted`.

## Fase 5 — Financeiro

1. No menu lateral aparece **Financeiro**, entre Agenda e Pessoas. Abra: o dashboard do mês mostra quatro cartões — **Recebido**, **A receber**, **Em atraso** e **Despesas do mês** — todos com valor do cenário, nenhum zerado.
2. A lista abaixo mostra os lançamentos do cenário: honorário contratual da Delta (3×, primeira parcela **Paga**), honorário de êxito da Delta (**Em aberto**), mensalidade da Iguaçu, custas da Delta e o aluguel do escritório como **Despesa**.
3. Troque o filtro **Situação** para "Atrasado": aparece o honorário do M. Ribeiro — a mesma parcela que o cartão "Em atraso" está somando.
4. Clique **Novo lançamento**. Escolha **Honorário contratual**, digite **R$ 1.000,00** no valor (teste digitar os números e ver o campo montar "R$ 10,00" → "R$ 1.000,00" sozinho), **3** parcelas, uma data de vencimento e salve.
5. Abra o lançamento criado: as três parcelas são **333,34 / 333,33 / 333,33** — a soma bate exatamente com R$ 1.000,00, nunca perde nem inventa centavo.
6. Tente lançar valor **R$ 0,00** ou **0 parcelas**: o sistema recusa, nada é gravado.
7. Numa parcela em aberto, clique **Dar baixa**. O status vira **Pago**, e ela some de "A receber" e entra em "Recebido". Clique **Desfazer baixa**: volta ao estado anterior.
8. Navegue para o **mês anterior** (‹): Recebido e A receber mudam para os números daquele mês; **Em atraso continua exatamente o mesmo** — ele não respeita o mês navegado, de propósito.
9. Clique **Exportar CSV** e abra o arquivo no Excel: acentos corretos, cada lançamento numa linha própria (não tudo numa coluna só), valores com vírgula decimal.
10. Abra o **Hub** do caso Delta → aba **Financeiro**: os lançamentos daquele processo aparecem ali, com **Total contratado**, **Recebido** e **Em aberto** no topo. Lance algo por essa aba — o processo já vem preenchido e travado.
11. **Papel:** entre como **assistente**. Ele lança uma despesa normalmente, mas os botões **Dar baixa**, **Desfazer baixa**, **Remover lançamento** e **Exportar CSV** não aparecem; tentando pela URL direta, recebe **403**.
12. **Isolamento (Nível 3, passo 1):** copie o link de um lançamento (o `uuid` aparece nas ações de baixa), entre na segunda conta e tente. Confirme também que o dashboard, a lista e o CSV da segunda conta nunca somam um centavo do primeiro escritório.
13. **Auditoria:** pelo Nível 3, passo 3, confira `financial_entry.created` e `financial_installment.updated` (a baixa).

## Fase 6 — Equipe, papéis e assentos

1. Login como **Marina** (admin). No menu lateral, seção **Escritório**, aparece **Equipe**. Abra: cinco membros — Marina, Paulo e Carla (**Ativo**), Ricardo Fontes (**Sem acesso**) e Juliana Prado (**Convite pendente**).
2. Clique **Novo membro**. Preencha nome, OAB e cargo, **sem** marcar "Dar acesso ao sistema", e salve: aparece na lista como **Sem acesso**, sem e-mail obrigatório.
3. Nesse mesmo membro, abra o menu de ações → **Convidar**: informe um e-mail e o papel **Advogado**, envie. O estado muda para **Convite pendente**. Confira `storage/logs/laravel.log`: o e-mail de convite chegou, com o link para definir a senha.
4. Abra o link do log numa aba anônima, defina a senha e entre: o login funciona, e voltando como Marina o membro aparece como **Ativo**.
5. No menu de ações de um membro **Ativo**, troque o papel (ex.: Advogado → Assistente): a mudança reflete na hora — teste tentando dar baixa financeira com esse usuário e confira que a permissão já mudou.
6. Tente **desativar** a própria Marina sendo ela o único admin: o sistema recusa com mensagem clara, nada muda.
7. Convide um segundo usuário como **Admin**, aceite o convite dele, e então desative a Marina: funciona. Se a Marina estivesse logada numa segunda aba, a próxima ação dela cai para o login.
8. **Papel:** entre como **advogado** ou **assistente**. Ambos veem a lista de Equipe, mas os botões de convidar, editar, remover, trocar papel e desativar não aparecem; tentando pela URL direta, recebem **403**.
9. **Isolamento (Nível 3, passo 1):** copie o link de edição de um membro (o `uuid` aparece nas ações), entre na segunda conta e cole — **404**.
10. **Auditoria:** pelo Nível 3, passo 3, confira `team_member.created`/`user.updated` (troca de papel, desativação).

## Exportação de dados (LGPD, portabilidade)

Distinto do backup de infraestrutura (ADR 006) — aqui é você baixando os próprios dados, não o operador restaurando um desastre.

1. Entre como **Marina** (admin). Abra **menu do usuário → Configurações → Meus dados**.
2. Clique **Solicitar exportação**. O botão fica desabilitado ("na fila"); em poucos segundos (com `composer dev` rodando, o worker já processa) a lista abaixo mostra **Pronta**, com o tamanho do arquivo e "disponível por mais 72h".
3. Confira o **sino**: há uma notificação "Sua exportação de dados está pronta". Confira `storage/logs/laravel.log`: o e-mail com o mesmo aviso está lá (sem SMTP no dev, cai no log).
4. Clique **Baixar** e abra o ZIP: `LEIA-ME.txt` explica a estrutura; `dados/` tem CSV e JSON de pessoas, processos, andamentos, agenda, financeiro e documentos; `documentos/` tem os **arquivos de verdade**, organizados por processo, incluindo todas as versões de um documento com mais de uma.
5. Tente **pedir de novo** imediatamente: recusa (uma exportação por hora).
6. **Papel:** entre como **advogado** ou **assistente**. O item "Meus dados" nem aparece em Configurações; a rota direta devolve **403**.
7. **Isolamento (Nível 3, passo 1):** copie o link de download de uma exportação, entre na segunda conta (mesmo sendo admin lá) e cole — **404**. Abra o ZIP da segunda conta e confirme que não há nenhuma linha nem nenhum arquivo do primeiro escritório.
8. **Expiração (dev):** em `php artisan tinker`, envelheça uma exportação (`App\Models\WorkspaceExport::first()->update(['expires_at' => now()->subHour()])`) e rode `php artisan exports:prune`. O arquivo some do disco (`storage/app/private/exports`), a linha some da tela, e o link de download passa a devolver 404.
9. **Auditoria:** pelo Nível 3, passo 3, confira `workspace_export.created`.

## Fase 7 — Billing do SaaS (assinaturas)

Com `BILLING_ENABLED=false` (o padrão), nada nesta fase é visível na prática — os passos 1–3 provam isso antes de ligar a flag. Os passos 4 em diante ligam a flag e precisam de credenciais de **sandbox** do Asaas (crie uma conta gratuita em asaas.com, ambiente sandbox, e pegue a API key em Integrações → API).

1. Com a flag desligada (padrão do `.env.example`), cadastre-se num workspace novo e confirme que nada muda: sem aviso de trial, sem trava, tudo funciona como antes desta fase.
2. Abra **Plano e cobrança** (menu lateral, seção Escritório) — a tela mostra o plano, os assentos em uso e os planos disponíveis, mesmo com a flag desligada.
3. Rode `php artisan workspace:grant-founding-partner {uuid-do-seu-workspace}` (pegue o uuid em `App\Models\Workspace::first()->uuid` no tinker). O status na tela vira **"Piloto (gratuito)"**.
4. **Sandbox de verdade:** preencha no `.env` `ASAAS_API_KEY` (sandbox), `ASAAS_BASE_URL=https://sandbox.asaas.com/api/v3`, `ASAAS_WEBHOOK_TOKEN` (invente um valor forte), e `BILLING_ENABLED=true`. Rode `php artisan config:clear`.
5. Cadastre um workspace novo (não founding partner) e, em **Plano e cobrança**, clique **Assinar** no plano Escritório. Você é redirecionado para o checkout hospedado do Asaas de verdade (sandbox) — escolha Pix, boleto ou cartão de teste (o Asaas documenta os dados de cartão de teste do sandbox).
6. No painel do Asaas (sandbox), configure o webhook apontando para `https://SEU-TUNEL/webhooks/asaas` (use `php artisan serve` + um túnel tipo `ngrok`/`cloudflared` em dev) com o mesmo valor de `ASAAS_WEBHOOK_TOKEN` no header `asaas-access-token`. Confirme o pagamento de teste no sandbox: o webhook chega, e a tela **Plano e cobrança** passa a mostrar **"Em dia"** e o pagamento no histórico.
7. **Idempotência:** no painel do Asaas, peça para reenviar o mesmo webhook (ou reenvie manualmente via `curl` com o mesmo payload). Confirme em `App\Models\BillingWebhookEvent::count()` (tinker) que não duplicou, e que `SubscriptionPayment` continua com uma linha só para aquele pagamento.
8. **Trava de escrita:** num workspace sem founding partner e sem assinatura, com a flag ligada, deixe o trial vencer (`App\Models\Workspace::first()->update(['trial_ends_at' => now()->subDay()])` no tinker). Tente cadastrar uma pessoa: o sistema recusa e sugere ir a **Plano e cobrança**; a listagem continua visível (leitura nunca trava).
9. **Limite de assentos:** num workspace Individual, tente convidar um segundo usuário — recusa citando o limite. Mude o plano para Escritório em **Plano e cobrança** e tente de novo — funciona.
10. **Isolamento (Nível 3, passo 1):** confirme que o histórico de pagamentos e o status de um workspace nunca aparecem para outro — nem mesmo via webhook (o `gateway_subscription_id` de um workspace nunca resolve para outro).
11. Depois de validar, desligue `BILLING_ENABLED` de volta se não for continuar testando — evita travar seu ambiente de dev por acidente.
