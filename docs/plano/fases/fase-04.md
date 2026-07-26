# Fase 4 — Documentos (plano detalhado)

Plano executado desta fase e as decisões tomadas, com o porquê. O que ficou construído está documentado em [modulos/documentos.md](../../modulos/documentos.md).

## Objetivo

Guardar os arquivos do escritório com segurança e ordem: upload validado de verdade, armazenamento privado, download só para quem pode, vínculo ao processo, versões e modelos.

O risco desta fase é diferente do da anterior. Na Fase 3 o pior erro era perder prazo; aqui é **entregar um arquivo a quem não devia** ou **aceitar um arquivo que não é o que diz ser** — um upload é a entrada mais direta que um atacante tem para dentro da aplicação.

## Decisões

### 1. Disco próprio fora do webroot, com uma única porta
`storage/app/private/documents`, sem URL pública e sem `serve`. Só a rota autenticada entrega bytes, e ela passa por `auth`, `verified`, global scope de workspace e `DocumentPolicy`. Descartados: `storage/app/public` com link simbólico (qualquer um com a URL baixa) e URL assinada (não conhece Policy nem tenant, e vaza por histórico/encaminhamento). Registrado no ADR [005](../../decisoes/005-armazenamento-de-documentos.md).

### 2. Nome no disco aleatório, nome do usuário só como dado
`{workspace_uuid}/{document_uuid}/{aleatório}.{ext}`. Mata path traversal, colisão e enumeração de uma vez. O nome original volta apenas no cabeçalho do download.

### 3. Três camadas na validação do arquivo
`mimetypes:` (conteúdo, via finfo) + `extensions:` (nome honesto) + `SafeUpload` (os dois têm de concordar). A terceira não é redundante: sem ela um executável renomeado passaria se o tipo real dele estivesse em qualquer ponto da whitelist. ZIP/RAR fora, porque não dá para inspecionar o interior.

### 4. Documento é identidade, versão são os bytes
Enviar de novo cria v2; a v1 continua baixável. Sobrescrever seria mais simples e apagaria justamente o que costuma importar num processo — a redação anterior. Cada versão guarda `sha256` e o disco em que foi escrita.

### 5. Modelo é copiado, não compartilhado
Compartilhar o `path` economizaria disco e faria a edição de uma cópia alterar o modelo de todos os processos.

### 6. Exclusão é soft delete, e só de admin/advogado
Diferente do compromisso de agenda (hard delete): documento pode ser prova. Sai da lista, fica no banco e no disco, com registro em `audit_logs`.

## Entregue

- **Domínio/suporte:** `AllowedUploads` (whitelist única), regra `SafeUpload`.
- **Dados:** migrations `documents` e `document_versions`; models + factories; disco `documents` em `config/filesystems.php`.
- **Aplicação:** Actions `CreateDocument`, `StoreDocumentVersion`, `UpdateDocument`, `DeleteDocument`, `DuplicateTemplate`; `DocumentPolicy`; FormRequests de upload, edição, nova versão e uso de modelo.
- **HTTP:** `DocumentController`, `DocumentVersionController`, `UseTemplateController`, `DocumentDownloadController`; `DocumentResource` (sem `disk` nem `path`).
- **Front:** página Documentos (abas Recentes/Modelos, busca, filtro por processo), `DocumentCard`, diálogos de envio, de versões e de uso de modelo, aba Documentos no Hub, item na sidebar.
- **Testes:** 5 arquivos feature — upload, download, autorização, versões e modelos, com isolamento de tenant em cada um.

## Pronto quando (atingido)

Documentos organizados por processo com download seguro: o advogado envia um arquivo, ele aparece no processo, baixa com o nome certo, versiona sem perder o anterior, e nada disso é alcançável de outro escritório. Um executável disfarçado de PDF é recusado na porta. `pint`, `npm run types`, `npm run build` e `php artisan test` (322) verdes.
