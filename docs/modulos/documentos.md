# Módulo: Documentos (Fase 4)

Arquivos do escritório — contratos, procurações, petições, comprovantes — guardados com segurança, ligados ao processo, versionados e reaproveitáveis como modelo.

O risco desta fase não é perder prazo: é **entregar um arquivo a quem não devia**, ou aceitar um arquivo que não é o que diz ser. Todo o desenho abaixo gira em torno disso.

## Os bytes ficam fora do alcance da web

Disco próprio `documents` em [config/filesystems.php](../../config/filesystems.php), com raiz em `storage/app/private/documents` — **fora do webroot**, sem `url` e sem `serve`. Não existe URL pública para um documento; a **única** porta é a rota autenticada de download, que passa por `auth`, `verified`, pelo global scope do workspace e pela `DocumentPolicy`.

O nome gravado no disco é aleatório e as pastas vêm de UUIDs:

```
{workspace_uuid}/{document_uuid}/{40 caracteres aleatórios}.pdf
```

Nada que o usuário digitou vira caminho. Isso mata de uma vez três coisas: *path traversal* (`../../.env`), colisão entre dois "contrato.pdf" e adivinhação do arquivo do vizinho pelo nome. O nome original sobrevive só como **coluna**, usada no cabeçalho do download.

## MIME real, nunca a extensão

A regra inviolável do CLAUDE.md, aplicada em três camadas em [StoreDocumentRequest](../../app/Http/Requests/Documents/StoreDocumentRequest.php):

| Camada | O que faz |
|---|---|
| `mimetypes:` | lê o **conteúdo** do arquivo (finfo), não o nome |
| `extensions:` | mantém o nome honesto sobre o que ele afirma ser |
| [`SafeUpload`](../../app/Rules/SafeUpload.php) | exige que **os dois concordem entre si** |

A terceira existe porque as duas primeiras, sozinhas, aceitariam um executável renomeado para `.pdf` se o tipo real dele estivesse em algum lugar da lista. `payload.exe` virado `contrato.pdf` e um `<?php system(...)` disfarçado são recusados — e há teste para cada um.

A lista de tipos aceitos vive num lugar só, [`AllowedUploads`](../../app/Support/Documents/AllowedUploads.php): PDF, DOC/DOCX, ODT, RTF, TXT, CSV, XLS/XLSX, JPG e PNG, até 20 MB. **ZIP e RAR ficam de fora de propósito**: não dá para inspecionar o que vem dentro, e aceitá-los seria um buraco exatamente na verificação acima.

No download, `Content-Disposition: attachment` com o nome original e `X-Content-Type-Options: nosniff` — o navegador nunca "adivinha" um upload para dentro de algo executável.

## Versões: enviar de novo nunca sobrescreve

`documents` guarda o que o documento **é**; `document_versions` guarda os **bytes**, um registro por upload. Enviar um arquivo novo cria a v2 e a v1 continua baixável, porque num sistema jurídico "a versão que protocolamos mês passado" costuma ser exatamente o que precisa ser provado. A "versão atual" é a de maior número (`currentVersion` via `ofMany('version','max')`).

Cada versão grava o `sha256` do arquivo — serve para provar depois que os bytes não foram trocados por baixo — e o `disk` em que foi escrita, para que migrar para S3 mais tarde não órfãe o que já existe.

A versão nova passa **pelas mesmas checagens** da primeira: a segunda não é mais confiável que a primeira.

## Modelos

Um modelo é um documento com `is_template`, que vive numa aba própria da listagem. **Usar modelo** copia o arquivo para um documento novo dentro do processo escolhido — cópia de verdade dos bytes, não caminho compartilhado: trabalhar na cópia jamais pode alterar o modelo de onde todos os outros processos partem, e apagar um não pode quebrar os demais.

## Camadas

```
DocumentController (listagem, metadados)     ─┐
DocumentVersionController (nova versão)      ─┤
UseTemplateController (copiar modelo)        ─┼─→ Actions → Document / DocumentVersion
DocumentDownloadController (a única porta)   ─┘        ↑
   → Store/UpdateDocumentRequest + SafeUpload   AllowedUploads (whitelist)
   ← DocumentResource (nunca expõe disk nem path)
```

`DocumentResource` **não** expõe `disk` nem `path`. O front conhece o documento por `uuid` e a versão por número; o caminho real nunca sai do servidor.

## Autorização

Três camadas, como todo recurso novo:

1. Global scope do workspace — documento de outro escritório é **404**, não 403, inclusive no download.
2. `DocumentPolicy` — todos veem, enviam e renomeiam; **apagar exige admin/advogado**, porque destruir o registro de uma prova é decisão de advogado (mesmo espírito de apagar prazo fatal ou arquivar processo).
3. Middleware `auth` + `verified`.

## Exclusão é arquivamento

Apagar um documento é **soft delete**: sai da listagem, as linhas e os arquivos ficam. Diferente do compromisso de agenda (que é hard delete, porque um compromisso cancelado não é histórico jurídico), um documento pode ser prova — e "alguém apagou por engano três meses atrás" precisa ter volta. A exclusão fica registrada na auditoria.

Tudo que escreve é auditado: `document.created`, `document.updated`, `document.deleted`, `document_version.created`.

## Telas

- **Documentos** (sidebar) — abas *Recentes* e *Modelos*, busca por nome, filtro por processo, envio, histórico de versões e "Usar modelo".
- **Hub do processo → aba Documentos** — os arquivos daquele processo, com envio já vinculado.

## Testes

| Arquivo | Prova |
|---|---|
| `tests/Feature/Documents/DocumentUploadTest.php` | upload feliz (linha + arquivo + checksum), **nome no disco não é o do usuário**, `../../` não escapa, **executável disfarçado de PDF recusado**, webshell PHP recusado, extensão fora da lista, tamanho excedido, processo de outro workspace recusado, auditoria |
| `tests/Feature/Documents/DocumentDownloadTest.php` | nome original volta, `nosniff`, **isolamento de tenant (404)**, exige login, versão de outro documento não vaza, versão inexistente é 404, linha apontando para arquivo sumido é 404 |
| `tests/Feature/Documents/DocumentAuthorizationTest.php` | **isolamento de tenant** em editar/apagar/listar, assistente não apaga, assistente envia e renomeia, apagar arquiva em vez de destruir, não move documento para processo alheio |
| `tests/Feature/Documents/DocumentVersionTest.php` | v2 não sobrescreve v1, **as duas baixam com conteúdo próprio**, versão nova passa pelas mesmas checagens, **isolamento**, auditoria |
| `tests/Feature/Documents/DocumentTemplateTest.php` | modelos em aba separada, cópia cria documento próprio com **arquivo próprio**, renomear na cópia, **modelo de outro workspace é 404**, processo de outro workspace recusado, documento comum não é modelo, processo é obrigatório |

Como conferir na mão: [testes/como-validar.md](../testes/como-validar.md), seção Fase 4.

## O que ficou de fora, e por quê

- **Antivírus no upload** (ClamAV): exige um serviço a mais na VPS. A whitelist + verificação de conteúdo cobre o vetor realista aqui (arquivo executável entrando disfarçado); varredura antivírus entra quando houver upload de terceiros — portal do cliente, Fase 10.
- **Pré-visualização no navegador**: renderizar arquivo de usuário no mesmo domínio é vetor de XSS. Por ora tudo é download com `attachment`.
- **Assinatura digital / ICP-Brasil**: assunto próprio, com validação de cadeia de certificados — não é armazenamento.
