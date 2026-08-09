# Módulo: Equipe (Fase 6)

Cadastro de quem trabalha no escritório, papéis (admin, advogado, assistente), "responsável sem acesso" (correspondente grátis e ilimitado, sem login) versus usuário com assento, convite por e-mail, promoção de responsável a usuário, troca de papel e desativação/reativação de acesso.

## O estado de acesso é derivado, nunca gravado

Mesmo raciocínio do semáforo de prazo (ADR 001) e do `PaymentStatusCalculator` da Fase 5: o banco guarda só os fatos — `team_members.user_id`, `users.email_verified_at`, `users.deactivated_at` — e `App\Support\Team\TeamMemberStatusCalculator` deriva o estado que a tela mostra:

| Estado | Condição |
|---|---|
| Sem acesso | `user_id` nulo — o correspondente grátis |
| Convite pendente | tem `user_id`, `email_verified_at` nulo |
| Ativo | tem `user_id`, `email_verified_at` preenchido, `deactivated_at` nulo |
| Desativado | `deactivated_at` preenchido — vence sobre os demais, mesmo se o convite nunca foi aceito |

## O convite reaproveita o "esqueci minha senha"

Em vez de uma tabela de convites com token próprio, `App\Actions\Team\InviteTeamMember` cria o `User` na hora (senha aleatória inutilizável, `role`, `invited_at`/`invited_by`) e chama `Password::sendResetLink()` — o mesmo broker que já move `forgot-password`/`reset-password/{token}` desde a Fase 0. `User::sendPasswordResetNotification()` está sobrescrito para escolher o texto: convite (`InviteToWorkspace`) se `email_verified_at` ainda é nulo, ou o `ResetPassword` padrão do Laravel senão — mesmo link, mesmo token, textos diferentes. `NewPasswordController::store` grava `email_verified_at` no momento em que a senha é definida pela primeira vez: o clique no link já prova a posse do e-mail. O porquê completo está no [ADR 009](../decisoes/009-convite-reaproveita-redefinicao-de-senha.md).

A mesma Action cobre dois casos do plano com o mesmo código: convidar alguém novo (cria o `TeamMember` junto) e promover um "responsável sem acesso" existente (liga `user_id` sem duplicar a linha).

## A trava do último admin

`App\Support\Team\LastAdminGuard` recusa qualquer troca de papel ou desativação que deixaria o escritório sem nenhum admin ativo — um escritório assim trava a si mesmo, sem ninguém para convidar, reativar ou trocar papel de volta. `ChangeTeamMemberRole` e `DeactivateTeamMember` consultam o guard antes de gravar.

## Desativar não é apagar

`DeactivateTeamMember` grava `deactivated_at` e apaga as sessões abertas do usuário (tabela `sessions`) na hora — quem estava logado perde a sessão já na próxima ação. O `TeamMember` continua existindo, processos em que ele é responsável não mudam, a auditoria de tudo que ele fez permanece. Duas garantias de efeito imediato, não só "na próxima requisição":

1. `LoginRequest::authenticate()` bloqueia um login novo, com mensagem clara.
2. `App\Http\Middleware\EnsureUserIsActive` (global, no grupo `web`) cobre quem já estava logado em outra aba/dispositivo.

## Sem acesso vs. remover

`TeamMemberPolicy::delete` só permite apagar (soft delete) quem nunca teve `user_id` — tirar o acesso de quem já é um usuário é `DeactivateTeamMember`, nunca apagar a linha. Mesmo raciocínio de manter `legal_cases.responsible_id` íntegro que já vale para `Person`.

## Camadas

```
TeamMemberController (index, store, update, destroy)         ─┐
TeamMemberAccessController (invite, resendInvite,             ┼─→ Actions (app/Actions/Team) → TeamMember / User
                             changeRole, deactivate, reactivate)│
   → Store/Update/InviteTeamMemberRequest, ChangeTeamMemberRoleRequest
   ← TeamMemberResource
```

## Autorização

1. Global scope do workspace — `team_member` de outro escritório é **404**.
2. `TeamMemberPolicy` — todos veem a equipe (é rotina, o mesmo dropdown de responsável que o cadastro de processo já usa); **cadastrar, editar, remover, convidar, reenviar, trocar papel, desativar e reativar exigem admin**.
3. Middleware `auth` + `verified`.

## Tela

- **Equipe** (sidebar, seção "Escritório") — cartão por membro com nome, cargo/OAB, badge de estado e as ações contextuais ao estado: Convidar (sem acesso), Reenviar convite (pendente), Trocar papel + Desativar (ativo), Reativar (desativado), Editar, Remover (só sem acesso).
- Cadastrar um membro novo é um diálogo só: campos de sempre, e um alternador "Dar acesso ao sistema" que revela e-mail + papel — desmarcado vira um responsável sem acesso grátis, marcado já dispara o convite.

## Testes

| Arquivo | Prova |
|---|---|
| `tests/Unit/Team/TeamMemberStatusCalculatorTest.php` | as quatro combinações de estado, desativado vencendo mesmo com convite pendente |
| `tests/Feature/Team/TeamMemberCrudTest.php` | cadastro, edição, remoção só de quem nunca teve acesso, **isolamento de tenant** |
| `tests/Feature/Team/InviteTest.php` | convite dispara `InviteToWorkspace`, aceitar grava `email_verified_at` e permite logar, promoção liga sem duplicar, e-mail já usado (mesmo de outro escritório) é recusado como validação, reenvio |
| `tests/Feature/Team/TeamMemberAuthorizationTest.php` | advogado/assistente veem mas não gerenciam |
| `tests/Feature/Team/AccessLifecycleTest.php` | troca de papel, trava do último admin, desativar/reativar, sessão encerrada na hora, login bloqueado, **isolamento de tenant** |

Como conferir na mão: [testes/como-validar.md](../testes/como-validar.md), seção Fase 6.

## O que ficou de fora, e por quê

- **Limite de assentos por plano:** a Fase 7 (billing) ainda não existe — convidar hoje não verifica nem cobra por assento. Cobrar por assento entra junto com a assinatura.
- **Editar o e-mail de login pela tela de Equipe:** uma vez com acesso, o e-mail é o de autenticação — mudá-lo é assunto de conta (Configurações), não deste cadastro.
- **Excluir de vez um usuário desativado:** hoje o ciclo pára em "desativado". Apagar de fato um `User` que já tem histórico (auditoria, processos como responsável) é uma decisão maior, fora do escopo desta fase.
- **Convite por link direto (sem e-mail):** o link do convite só existe dentro do e-mail enviado — não há uma tela para o admin copiar/reenviar o link manualmente, hoje é sempre "reenviar convite" pelo mesmo canal.
