# ADR 009 — Convite reaproveita a redefinição de senha

*Fase 6 (Equipe). Status: **implementado**.*

## Contexto

A Fase 6 precisa de um jeito de dar acesso a alguém: o admin informa nome, e-mail e papel, e a pessoa convidada define a própria senha e entra. O desenho óbvio é uma tabela de convites com token próprio, um controller de aceite dedicado e um e-mail dedicado — o padrão que a maioria dos SaaS de "times" implementa (Jetstream Teams, por exemplo).

O Juris já tem, desde a Fase 0, um mecanismo que resolve exatamente o mesmo problema de fundo — "provar a posse de um e-mail e deixar a pessoa escolher uma senha através de um link com token" — para "esqueci minha senha": `Password::sendResetLink()`, a tabela `password_reset_tokens`, as rotas `forgot-password`/`reset-password/{token}`, o `NewPasswordController` e a tela React correspondente, todos já testados e em produção.

## Decisão

O convite **cria o `User` na hora**, com senha aleatória inutilizável (`Hash::make(Str::random(40))`) e `role`/`invited_at`/`invited_by` preenchidos, e chama `Password::sendResetLink(['email' => $user->email])` — o mesmo broker do "esqueci minha senha". A pessoa convidada recebe um link para a mesma tela `reset-password/{token}` que já existe, define a senha ali, e está dentro.

Duas diferenças pontuais em cima do broker padrão, nenhuma delas uma rota nova:

1. **`User::sendPasswordResetNotification()` está sobrescrito** para escolher o texto do e-mail: se `email_verified_at` ainda é nulo (o convite nunca foi aceito), envia `App\Notifications\InviteToWorkspace` ("Você foi convidado…"); senão, o `Illuminate\Auth\Notifications\ResetPassword` padrão do Laravel ("Redefinir senha…"). Mesmo link, mesmo token — só a saudação muda, porque o mesmo link legitimamente serve às duas situações (um usuário ativo também pode "esquecer a senha" depois).
2. **`NewPasswordController::store` grava `email_verified_at`** no momento em que a senha é definida pela primeira vez, se ainda não havia sido definida. Clicar no link e escolher uma senha já prova a posse do e-mail — pedir uma verificação separada depois seria redundante, e é exatamente o sinal que `TeamMemberStatusCalculator` usa para virar "pendente" em "ativo".

Nenhum throttle de reenvio próprio foi escrito: `Password::sendResetLink()` já recusa reenviar para o mesmo e-mail antes de 60 segundos (config `auth.passwords.users.throttle`), suficiente para impedir um "reenviar convite" virar spam.

## Consequência

- Zero rotas novas, zero controller novo, zero tela nova para o fluxo de aceite — o convite entra por cima de um caminho que já tinha testes de feature cobrindo token inválido, token expirado, e-mail incorreto.
- Um único ponto de verdade para "como alguém entra num escritório pela primeira vez": o broker de senha do Laravel. Um bug de segurança nesse caminho (token replay, força bruta) só existe num lugar para corrigir, não em dois mecanismos paralelos.
- O texto do e-mail depende de estado (`email_verified_at`), não de qual fluxo o originou — um efeito colateral aceitável: se um admin "convida" alguém que por acaso já tem uma conta ativa noutro contexto isso é barrado antes (e-mail já existe, `Rule::unique`), então a ambiguidade nunca chega a acontecer na prática.

## Alternativas descartadas

- **Tabela `invitations` própria, com token e expiração dedicados**: mais duas migrations, um controller de aceite, uma tela — todo esse código replicaria, com um segundo conjunto de bugs possíveis, o que o broker de senha do Laravel já faz corretamente. Rejeitado por duplicar uma responsabilidade já resolvida, contra a diretriz do projeto de não reinventar o que a framework já oferece.
- **Convite por link mágico sem senha (login direto ao clicar)**: mais simples para o convidado, mas um link de e-mail que autentica sozinho, sem exigir escolher uma senha, é mais perigoso se o e-mail for encaminhado ou ficar num histórico de navegador compartilhado — o mesmo argumento que o [ADR 005](005-armazenamento-de-documentos.md) já usou contra URLs assinadas para documentos.

## Fora de escopo, com motivo

- **Expirar o convite antes de aceito**: o link herda a expiração do broker de senha (`auth.passwords.users.expire`, 60 minutos por padrão) — reenviar já gera um token novo. Uma política de expiração diferente para convite vs. redefinição normal não parece justificada ainda.
- **Limite de assentos por plano**: a Fase 7 (billing) ainda não existe — ver [`docs/modulos/equipe.md`](../modulos/equipe.md).
