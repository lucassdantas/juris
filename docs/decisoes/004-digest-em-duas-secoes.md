# ADR 004 — Digest diário: duas seções, nada filtrado

*Fase 3 (fechamento). Status: **implementado**.*

## Contexto

O e-mail/sino das 07:00 (`DailyDeadlineDigest`) mandava a lista de prazos do **escritório inteiro**, igual para todo mundo, com o assunto "seus prazos de hoje". Num escritório de 1 a 3 pessoas isso é o comportamento certo: todos precisam saber de tudo. Num de dez, cada pessoa recebe diariamente uma lista majoritariamente de prazos alheios — e o risco conhecido é o e-mail virar ruído, ser ignorado por hábito, e no dia em que houver um prazo *dela* ali, ela não abrir.

## Decisão

O digest passa a ter **duas seções por destinatário**, e **nenhum prazo é removido de ninguém**:

1. **Seus prazos** — evento com `assigned_to` apontando para o `TeamMember` do destinatário, **ou** de um processo em que ele é o `responsible_id`.
2. **Do escritório** (ou "Também no escritório", quando ele já tem prazos próprios) — todo o resto.

No sino, os itens próprios vêm primeiro e marcados; a lista continua completa.

Quem não tem `TeamMember` vinculado simplesmente não tem nada "próprio" e recebe tudo na seção do escritório — exatamente o comportamento anterior.

## Alternativa descartada: filtrar de verdade

Mandar para cada um só o que é seu deixaria o e-mail bem mais curto, mas um prazo atribuído a um colega de férias sairia do radar de **todas** as outras pessoas. Num sistema jurídico prazo perdido é o pior erro possível: a assimetria manda errar para o lado de mostrar demais, não de esconder. Um filtro de verdade só faz sentido, se fizer, quando a Fase 6 trouxer papéis e assentos de verdade — e mesmo lá, com um caminho para alguém enxergar o que ficou de fora.

## Consequência

- Como o conteúdo agora varia por destinatário, o envio deixou de ser um `Notification::send($users, ...)` coletivo e passou a ser um `notify()` por usuário. O custo em queries **não** subiu: os eventos são carregados uma vez por workspace e o mapa `user_id → team_member_id` sai de uma query só; a partição é em memória.
- O assunto virou "Juris — prazos de hoje" e a chamada "O escritório tem N prazos vencidos…", porque a lista é do escritório — o assunto antigo prometia algo que o conteúdo não era.
- O escopo por tenant continua explícito (`workspace_id` filtrado em toda query, inclusive na busca dos `TeamMember`), já que o comando roda sem usuário autenticado e o global scope fica inerte. Há teste para o caso perverso de um `TeamMember` de outro workspace apontando para o mesmo `user_id`.
