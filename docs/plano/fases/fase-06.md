# Fase 6 — Equipe, papéis e assentos (plano detalhado)

Plano executado desta fase e as decisões tomadas, com o porquê. O que ficou construído está documentado em [modulos/equipe.md](../../modulos/equipe.md).

## Objetivo

Papéis (admin, advogado, assistente) com Policy por papel, "responsável sem acesso" (correspondente grátis e ilimitado, cadastrado sem login) versus usuário com assento, convite por e-mail, promoção de responsável a usuário. Pronto quando um escritório com N usuários e correspondentes gratuitos funciona.

Decisões de produto confirmadas antes de implementar: a fase também entrega **desativar acesso** de um usuário com assento (sem apagar seu histórico) e **trocar o papel** de um usuário a qualquer momento — fechando o ciclo de vida completo (convidar → ativo → desativado), com a trava de nunca deixar o escritório sem nenhum admin.

## Decisões

### 1. O convite reaproveita o broker de "esqueci minha senha", não uma tabela própria
`InviteTeamMember` cria o `User` na hora e chama `Password::sendResetLink()` — o mesmo mecanismo que a Fase 0 já tem, testa e usa. Zero rotas novas, zero controller de aceite novo. Registrado no [ADR 009](../../decisoes/009-convite-reaproveita-redefinicao-de-senha.md).

### 2. Estado de acesso é derivado, nunca gravado
Mesmo padrão do semáforo de prazo (ADR 001) e do `PaymentStatusCalculator` (Fase 5): `TeamMemberStatusCalculator` deriva sem acesso/pendente/ativo/desativado de `team_members.user_id` + `users.email_verified_at` + `users.deactivated_at`. Nenhuma coluna própria de status para dessincronizar do fato assim que alguém aceita um convite ou é desativado.

### 3. Uma Action cobre convidar alguém novo e promover um responsável existente
`InviteTeamMember::execute(?TeamMember $teamMember, array $data, User $inviter)` — quando `$teamMember` é `null`, cria um novo; quando já existe (um "responsável sem acesso" recebendo login), só liga `user_id`, sem duplicar a linha. A permissão para convidar é a mesma nos dois casos (`TeamMemberPolicy::invite`, admin), então não há necessidade de duas Actions nem duas ability separadas.

### 4. Nunca deixar o escritório sem nenhum admin ativo
`LastAdminGuard::wouldLeaveWorkspaceWithoutAdmin()` recusa (`ValidationException`, 422) qualquer troca de papel ou desativação que zeraria a contagem de admins ativos do workspace. Um escritório sem admin trava a si mesmo — ninguém sobra para convidar, reativar ou trocar papel de volta.

### 5. Desativar revoga acesso sem apagar histórico, com efeito imediato
`DeactivateTeamMember` grava `deactivated_at` e apaga as sessões abertas do usuário (`DB::table('sessions')->where('user_id', ...)->delete()`) na mesma transação — quem estava logado perde a sessão já na próxima ação, não só depois de expirar. Duas camadas cobrem o resto: `LoginRequest` bloqueia login novo, `EnsureUserIsActive` (middleware global) cobre quem já estava logado em outro dispositivo. `RemoveTeamMember` (soft delete de verdade) só é permitido para quem nunca teve `user_id` — tirar acesso de um usuário é sempre desativar, nunca apagar a linha, pelo mesmo motivo que `Person` nunca é apagada de verdade enquanto referenciada.

### 6. Papel: todos veem a equipe, só admin gerencia
Mais restrito que o Financeiro da Fase 5 (lá, admin+advogado dão baixa): aqui, cadastrar, editar, remover, convidar, reenviar convite, trocar papel, desativar e reativar são todos admin-only. Ver quem está na equipe é rotina — o mesmo dropdown de responsável que o cadastro de processo já usa desde a Fase 0.

## Entregue

- **Domínio:** enum `TeamMemberStatus` (com `label()`); `TeamMemberStatusCalculator` (puro); `LastAdminGuard`.
- **Dados:** migration `add_access_lifecycle_to_users_table` (`invited_at`, `invited_by`, `deactivated_at` em `users`); `User` ganha `invitedBy()`, `isActive()`/`isDeactivated()`, e o override de `sendPasswordResetNotification()`; `TeamMember` ganha `status()`.
- **Aplicação:** Actions `CreateTeamMember`, `UpdateTeamMemberDetails`, `RemoveTeamMember`, `InviteTeamMember`, `ResendInvite`, `ChangeTeamMemberRole`, `DeactivateTeamMember`, `ReactivateTeamMember` (`app/Actions/Team/`); `TeamMemberPolicy`; FormRequests; notificação `InviteToWorkspace`; middleware `EnsureUserIsActive`.
- **HTTP:** `TeamMemberController` (index, store, update, destroy) e `TeamMemberAccessController` (invite, resendInvite, changeRole, deactivate, reactivate); `TeamMemberResource` estendido com e-mail, telefone, estado e papel.
- **Front:** página Equipe, `TeamMemberCard`, `TeamMemberFormDialog` (cadastro com o alternador "dar acesso"), `InviteDialog` (promoção), `TeamMemberStatusBadge`; seção "Escritório" nova na sidebar (`NavMain` ganha `label` opcional).
- **Cenário:** `DemoSeeder` ganha um responsável sem acesso e um convite pendente, através das Actions reais — os três estados não triviais já vêm prontos para a demonstração.
- **Testes:** `TeamMemberStatusCalculator` (unit) + CRUD, convite, autorização por papel e ciclo de acesso (feature) — 26 testes novos, com isolamento de tenant em cada endpoint. `status-badge` e o alternador do formulário no Vitest (8 testes novos).

## Achados durante a implementação

- **`MassAssignmentException` latente, mesma causa da Fase 5:** `invited_at`, `invited_by` e `deactivated_at` não estavam em `User::$fillable`. Como `Model::preventSilentlyDiscardingAttributes` só está ligado fora do ambiente de testes, os testes de feature (que rodam em `APP_ENV=testing`) passavam silenciosamente enquanto as Actions gravavam `null` nesses campos — pego só ao inspecionar o estado gravado no banco em vez de confiar apenas no código de retorno HTTP. Corrigido adicionando os três campos ao `$fillable` (nenhum FormRequest de usuário comum os expõe via `validated()`, então a superfície de mass-assignment continua fechada na prática).
- **Guest middleware nas rotas de senha:** os testes de convite e de login bloqueado inicialmente falhavam porque `actingAs()` mantinha a sessão do admin ativa ao chamar `/reset-password` e `/login`, ambas atrás do middleware `guest` — um redirect silencioso para `/dashboard` em vez de exercitar o controller. Corrigido fazendo logout explícito no teste antes de simular a ação do convidado, mais fiel a um browser real.

## Pronto quando (atingido)

Um admin cadastra um responsável sem acesso, convida alguém com um papel, vê o convite pendente virar ativo quando a pessoa define a senha, promove um responsável existente sem duplicar cadastro, troca papel de um usuário ativo, e desativa acesso sem perder o histórico dele — sem conseguir zerar os admins do escritório. Nada disso alcançável de outro escritório. `pint`, `npm run types`, `npm run build`, `npm run test:js` (58) e `php artisan test` (476) verdes.
