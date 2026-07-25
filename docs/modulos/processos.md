# Módulo: Processos e Hub do Processo (Fase 2)

Cadastro de processos (litigiosos e consultivos), vínculo de pessoas por papel, e linha do tempo de andamentos manuais.

## A decisão central: papel é por processo, cliente vira parte automaticamente

Como decidido na Fase 1, uma pessoa não carrega um papel fixo — ele é definido ao vincular a pessoa a um processo. `legal_cases.client_id` aponta para o cliente do caso; ao criar o processo, `App\Actions\LegalCases\CreateLegalCase` também cria a `CaseParty` correspondente (`role=client`, `is_client=true`) numa única transação. Os dois vocabulários (cliente do caso, partes do caso) nunca ficam fora de sincronia.

Processo pode nascer **pré-processual** (`cnj_number` null, `phase=pre_litigation`) e ganhar o número do CNJ depois, sem perder `case_parties` nem `case_movements` — unicidade de `cnj_number` é por workspace, não global.

## Número CNJ: validação real do dígito verificador

`app/ValueObjects/Cnj.php` segue o mesmo contrato de `Cnpj`/`Cpf`: **um VO existente é sempre válido**, validação no construtor.

Formato: `NNNNNNN-DD.AAAA.J.TR.OOOO` (Resolução CNJ 65/2008). O dígito verificador é Módulo 97-10 (ISO 7064) calculado **dígito a dígito** sobre a string (nunca convertendo para inteiro de 18-20 dígitos) — portável entre plataformas.

Um detalhe não-óbvio do algoritmo oficial: o cálculo **rearranja** os dígitos, movendo o DV para o final da sequência (`sequencial + ano + segmento + tribunal + unidade + DV`), em vez de usar a ordem natural de exibição. Isso foi conferido contra a descrição pública do algoritmo antes de implementar — errar essa rearrumação faria o VO rejeitar números reais válidos ou aceitar números inválidos. `tests/Unit/ValueObjects/CnjTest.php` prova o dígito correto, dígito errado, comprimento errado e texto sem dígitos.

`app/Rules/ValidCnj.php` é a regra usada nos FormRequests, mensagem em pt-BR.

## `team_members`: mínima, à frente da Fase 6

`legal_cases.responsible_id` aponta para `team_members`, não para `users` (mesma razão do design: "responsável sem acesso" é gratuito, promovê-lo a usuário é só criar o `User` e preencher `team_members.user_id` — a FK do processo nunca muda). A tabela criada nesta fase só tem as colunas do schema; convites, papéis de equipe e UI de gestão ficam para a Fase 6.

`App\Actions\Auth\RegisterUser` cria o `team_member` do dono da conta no mesmo commit do registro, para que todo workspace novo já tenha alguém disponível como responsável. Como esse `team_member` é criado **antes** do login existir, o auto-preenchimento de `workspace_id` do trait `BelongsToWorkspace` (que depende de `Auth::user()`) não se aplica — a associação é feita explicitamente com `$model->workspace()->associate($workspace)` em vez de passar `workspace_id` no array do `create()` (que seria descartado silenciosamente, pois não é `$fillable`, e derrubaria a constraint `NOT NULL`). O mesmo padrão foi aplicado no `DemoSeeder`.

## Semáforo de prazo: componente único, dado adiado para a Fase 3

O design exige um semáforo idêntico em todo o sistema. `resources/js/components/ui/deadline-badge.tsx` já é essa fonte única (usa os tokens `--color-deadline-{danger,warning,ok}` de `app.css`), mas a lista de processos (`LegalCaseListResource.next_deadline`) sempre envia `null` até a Fase 3 alimentar `calendar_events` — a UI mostra "— sem prazo" em vez de simular um estado que ainda não existe.

## Camadas

```
LegalCaseController (fino)
   → Store/UpdateLegalCaseRequest       (validação + prepareForValidation do CNJ)
   → CreateLegalCase / UpdateLegalCase / ArchiveLegalCase   (Actions)
   → LegalCase (Model)
   ← LegalCaseListResource (lista) / LegalCaseResource (Hub)
```

`CasePartyController` e `CaseMovementController` seguem o mesmo padrão, aninhados sob o processo; autorização delega para `LegalCasePolicy::update` do processo pai — partes e andamentos não têm Policy própria.

## Autorização

Três camadas, como todo recurso novo:
1. Global scope do workspace (processo de outro escritório é inalcançável — 404, não 403).
2. `LegalCasePolicy` — assistente cria e edita, mas **não arquiva** (perder o lugar no andamento ativo é uma decisão de advogado/admin).
3. Middleware `auth` + `verified` na rota.

## Exclusão

Arquivar é soft delete: `ArchiveLegalCase` marca `status=archived` e aplica `deleted_at`. Dado jurídico nunca é destruído — o histórico de partes, andamentos e (nas próximas fases) financeiro e documentos sobrevive a um processo arquivado.

## Testes

| Arquivo | Prova |
|---|---|
| `tests/Unit/ValueObjects/CnjTest.php` | dígito verificador, rearranjo correto do algoritmo, comprimento, `tryFrom` |
| `tests/Feature/Cases/LegalCaseCrudTest.php` | criar (com auto-`CaseParty` do cliente), editar, arquivar, buscar, filtrar, auditoria |
| `tests/Feature/Cases/LegalCaseValidationTest.php` | CNJ inválido/duplicado recusado, cliente/responsável de outro workspace recusado, valor negativo recusado |
| `tests/Feature/Cases/LegalCaseAuthorizationTest.php` | **isolamento de tenant**, papéis (assistente não arquiva) |
| `tests/Feature/Cases/CasePartyTest.php` | vincular/desvincular, unicidade (pessoa+papel), **isolamento** |
| `tests/Feature/Cases/CaseMovementTest.php` | adicionar/remover andamento, data futura recusada, **isolamento** |

Factories geram CNJ com dígito verificador **correto** (`LegalCaseFactory::fakeCnj()`), seguindo a mesma regra da Fase 1: uma factory que produz dado inválido testaria algo que o usuário nunca conseguiria criar.

Como conferir na mão: [testes/como-validar.md](../testes/como-validar.md), seção Fase 2.
