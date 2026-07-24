# Módulo: Pessoas (Fase 1)

Cadastro único de todo mundo que aparece num processo: clientes, partes contrárias, advogados externos e peritos.

## A decisão central: papel é por processo, não por pessoa

Uma pessoa **não tem** um campo "é cliente" ou "é parte contrária". O papel é definido quando ela é vinculada a um processo (Fase 2), porque a mesma pessoa pode ser cliente num caso e parte contrária em outro — situação corriqueira num escritório. Foi assim que o redesign propôs (tela 4a) e é assim que o schema funciona.

Consequência prática: as abas "Clientes · Partes contrárias · Advogados" da tela 2c só ganham conteúdo real na Fase 2, quando existirem vínculos. Hoje a listagem mostra todas as pessoas do escritório.

## Validação de CPF e CNPJ

`app/ValueObjects/` — `Cpf`, `Cnpj` e a interface `Document` que ambos implementam.

Regra do projeto: **um Value Object existente é sempre válido**. A validação acontece no construtor; quem recebe um `Cpf` não precisa checar nada.

O que é rejeitado:
- dígito verificador incorreto (o cálculo real da Receita, não contagem de caracteres);
- sequências repetidas (`111.111.111-11`) — passam na matemática dos dígitos, mas nunca são emitidas;
- comprimento errado e texto que não contém dígitos.

`DocumentFactory` decide entre CPF e CNPJ pela quantidade de dígitos. `tryFromString()` devolve `null` em vez de lançar exceção, para os casos em que documento inválido não é erro (leitura de dado legado).

**Armazenamento:** só dígitos, no banco. Formatação é assunto de exibição (`documentFormatted()`). Assim `529.982.247-25` e `52998224725` são o mesmo registro, e a busca funciona dos dois jeitos.

**Unicidade:** um documento não se repete dentro do escritório, mas pode existir em escritórios diferentes — dois advogados podem ter o mesmo cliente. É um índice composto `(workspace_id, document)`.

`app/Rules/ValidDocument.php` é a regra de validação usada nos FormRequests. Ela também cobra coerência: uma pessoa jurídica não pode ter CPF, e vice-versa.

## Preenchimento automático pelo CNPJ

Interface `CompanyDataProvider` (`app/Services/CompanyData/`) com três implementações:

| Implementação | Uso |
|---|---|
| `BrasilApiCompanyDataProvider` | produção — BrasilAPI, gratuita, sem chave |
| `FakeCompanyDataProvider` | testes e desenvolvimento sem internet |

Três cuidados que valem mencionar:
- **Resposta em cache por 24h.** Dado de registro quase não muda; poupa chamadas a um serviço gratuito que não controlamos.
- **Falha nunca quebra o formulário.** Provedor fora do ar devolve `null`, registra um aviso no log, e o advogado digita à mão.
- **Rota com rate limit** (20/min): ela é um proxy para um terceiro.

Trocar de provedor é escrever uma classe nova e mudar uma linha no `AppServiceProvider` — nada no domínio muda.

## Camadas

```
PersonController (fino)
   → StorePersonRequest / UpdatePersonRequest  (validação + prepareForValidation)
   → CreatePerson / UpdatePerson / DeletePerson (Actions)
   → Person (Model)
   ← PersonResource (DTO enviado ao React)
```

Detalhe do `prepareForValidation`: documento e CEP são normalizados para dígitos **antes** de validar. Mas quando o usuário digita algo sem nenhum dígito ("não é um cpf"), o valor original é preservado — se virasse string vazia, a regra `nullable` aceitaria em silêncio e gravaria uma pessoa sem documento. Esse caso tem teste.

## Exclusão

**Soft delete.** Dado jurídico é arquivado, nunca destruído: uma pessoa removida hoje pode estar referenciada no histórico de um processo. Além disso, a Policy só permite exclusão a **admin e advogado** — assistente cadastra e edita, mas não apaga.

## Autorização

Três camadas, como manda `seguranca/seguranca-e-lgpd.md`:
1. global scope do workspace (dado de outro escritório é inalcançável — devolve 404, não 403);
2. `PersonPolicy` (o que cada papel pode fazer);
3. middleware `auth` + `verified` na rota.

## Testes

| Arquivo | Prova |
|---|---|
| `tests/Unit/ValueObjects/CpfTest.php` | dígito verificador, sequências repetidas, comprimento, formatação |
| `tests/Unit/ValueObjects/CnpjTest.php` | idem para CNPJ |
| `tests/Unit/ValueObjects/DocumentFactoryTest.php` | escolha entre CPF/CNPJ, comportamento do `tryFromString` |
| `tests/Feature/People/PersonCrudTest.php` | criar, editar, remover, buscar, auditoria |
| `tests/Feature/People/PersonValidationTest.php` | toda entrada inválida rejeitada, duplicidade por escritório |
| `tests/Feature/People/PersonAuthorizationTest.php` | isolamento entre escritórios e permissões por papel |
| `tests/Feature/People/CompanyLookupTest.php` | consulta de CNPJ, provedor fora do ar, CNPJ inválido não chega ao terceiro |

As factories geram CPF e CNPJ **com dígitos verificadores corretos** — de propósito: factory que produz dado inválido faz o teste exercitar algo que o usuário nunca conseguiria criar. Esse bug foi encontrado pelos próprios testes durante o desenvolvimento.

Como conferir na mão: [testes/como-validar.md](../testes/como-validar.md), seção Fase 1.
