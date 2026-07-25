# Como validar cada etapa

Guia prático para você conferir, com as próprias mãos, se uma fase entregou o que prometeu. São três níveis: o automático (rápido, pega regressão), o manual (você usando o sistema) e o de segurança (o que mais importa num sistema jurídico).

## Nível 1 — Verificação automática (30 segundos)

Rode os quatro comandos abaixo. **Se algum falhar, a fase não está pronta** — pode me cobrar.

```bash
vendor/bin/pint --test   # formatação do PHP: deve dizer "PASS"
npm run types            # TypeScript: não pode imprimir NENHUM erro
npm run build            # build de produção: deve terminar com "built in ..."
php artisan test         # testes: deve terminar com "Tests: N passed" e nada em vermelho
```

No Windows, prefixe o PATH conforme [ambiente/desenvolvimento.md](../ambiente/desenvolvimento.md).

**Contagem atual esperada: 201 testes passando** (Fases 0, 1, 2 e 3).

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
9. **Prova do fuso (opcional, dev):** em `php artisan tinker`, `App\Support\Deadlines\DeadlineCalculator::stateFor(\Carbon\CarbonImmutable::parse('2026-07-25 23:59:59','America/Sao_Paulo'), null, \Carbon\CarbonImmutable::parse('2026-07-25 22:00','America/Sao_Paulo'))->value` deve ser `danger` (vence hoje), mesmo que em UTC já seja o dia seguinte.
10. **E-mail diário:** `php artisan deadlines:send-digest` envia o resumo. Sem SMTP no dev, ele cai no log (`storage/logs/laravel.log`) — confira que só quem tem prazo vencido/de hoje recebe.
11. Faça o teste de isolamento (Nível 3, passo 1) com o link... na verdade eventos não têm URL própria: crie um evento numa segunda conta e confirme, pela primeira conta, que ele **não** aparece na agenda nem no Meu Dia, e que o semáforo de um processo do outro escritório nunca vaza.
