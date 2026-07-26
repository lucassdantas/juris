# ADR 005 — Armazenamento e entrega de documentos

*Fase 4. Status: **implementado**.*

## Contexto

O sistema passa a guardar arquivos do cliente: contratos, procurações, petições, comprovantes. Diferente do resto do produto, aqui o dado não é uma linha no banco que o Eloquent isola sozinho — é um arquivo, que pode ser servido pelo servidor web sem passar por nenhuma camada nossa se for guardado no lugar errado. E é um arquivo que **chega de fora**: um upload é a entrada mais direta que um atacante tem para dentro da aplicação.

## Decisões

### 1. Disco próprio, fora do webroot, sem URL

`documents` em `config/filesystems.php`, raiz em `storage/app/private/documents`, sem `url` e sem `serve`. A única forma de chegar aos bytes é a rota autenticada, que passa por `auth` + `verified`, pelo global scope do workspace e pela `DocumentPolicy`.

Descartado guardar em `storage/app/public` com link simbólico: qualquer um com a URL baixaria o contrato de qualquer escritório. Descartado também servir por `Storage::url()` assinado — a URL assinada não sabe de Policy nem de tenant, e vazaria por histórico de navegador e por encaminhamento de link.

Ter disco próprio (em vez de reaproveitar `local`) também é o que torna a migração para S3 na Fase 7 uma mudança de config: cada versão grava **em qual disco** foi escrita, então o que já existe não fica órfão.

### 2. O nome do arquivo no disco é aleatório

`{workspace_uuid}/{document_uuid}/{Str::random(40)}.{ext}`. Nada digitado pelo usuário entra no caminho. Isso resolve de uma vez path traversal, colisão entre dois "contrato.pdf" e enumeração por nome. O nome original vira coluna, usada só no `Content-Disposition` do download (e passado por `basename()` antes de ser gravado).

### 3. MIME do conteúdo, com três camadas que se cobrem

`mimetypes:` (lê o conteúdo via finfo) + `extensions:` (mantém o nome honesto) + a regra `SafeUpload`, que exige que os dois **concordem**. A terceira não é redundante: sem ela, um executável renomeado para `.pdf` passaria se o tipo real dele estivesse em qualquer lugar da lista permitida.

ZIP e RAR ficaram **fora da whitelist**: não há como inspecionar o conteúdo de um arquivo compactado, então aceitá-los abriria um buraco exatamente na verificação que acabamos de montar.

### 4. Versão nova em vez de sobrescrita

Um documento é uma identidade; os bytes são uma versão. Enviar de novo cria v2 e mantém v1 baixável. Sobrescrever seria mais simples e destruiria justamente o que num processo costuma importar: a redação anterior. Cada versão guarda `sha256`, para que se possa provar depois que os bytes não foram trocados por baixo.

### 5. Modelo é copiado, não compartilhado

"Usar modelo" duplica o arquivo. Compartilhar o mesmo `path` entre modelo e cópias economizaria disco e criaria dois problemas sérios: trabalhar na cópia mexeria no modelo de todos os outros processos, e apagar um documento quebraria os demais.

### 6. Exclusão é soft delete

Ao contrário do compromisso de agenda (hard delete — compromisso cancelado não é histórico jurídico), documento pode ser prova. Sai da listagem, permanece no banco e no disco, com a exclusão registrada em `audit_logs`, e só admin/advogado pode fazê-lo.

## Consequência

- Nenhum arquivo é alcançável sem passar por autenticação, tenant e Policy — provado por teste, inclusive o caso de baixar documento de outro escritório (404).
- Um upload malicioso (executável ou webshell disfarçado de PDF) é recusado na porta, com teste para cada disfarce.
- O disco cresce: nada é apagado de verdade e versões se acumulam. É uma troca consciente — num domínio em que apagar prova é o erro caro, espaço em disco é o problema barato. Política de retenção, se necessária, vira assunto próprio quando houver volume real.

## Fora de escopo, com motivo

- **Antivírus (ClamAV)**: mais um serviço na VPS; a whitelist + verificação de conteúdo cobre o vetor realista enquanto quem envia é o próprio escritório. Reavaliar no portal do cliente (Fase 10), quando terceiros passarem a enviar arquivos.
- **Pré-visualização no navegador**: renderizar arquivo de usuário no mesmo domínio é vetor de XSS. Tudo é `attachment` + `nosniff`.
- **Assinatura digital / ICP-Brasil**: validação de cadeia de certificados é assunto próprio, não armazenamento.
