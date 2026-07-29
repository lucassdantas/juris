<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\FinancialEntry;
use App\Models\User;

/**
 * Second layer of authorization for financial entries. Everyone in the
 * office sees and lança lançamentos — cadastrar uma custa ou uma despesa é
 * rotina de secretaria. Dar baixa, excluir e exportar são decisões de quem
 * responde pelo escritório: mesmo espírito da DocumentPolicy, onde o
 * assistente envia e renomeia um documento mas não apaga.
 */
class FinancialEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, FinancialEntry $entry): bool
    {
        return $this->sameWorkspace($user, $entry);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, FinancialEntry $entry): bool
    {
        return $this->sameWorkspace($user, $entry);
    }

    /**
     * Excluir um lançamento apaga histórico financeiro do escritório — mesmo
     * espírito de apagar um documento ou arquivar um processo.
     */
    public function delete(User $user, FinancialEntry $entry): bool
    {
        return $this->sameWorkspace($user, $entry) && $this->manages($user);
    }

    /**
     * Declarar que um cliente pagou é uma afirmação sobre dinheiro que entrou
     * — quem responde pelo escritório, não quem lançou a cobrança.
     */
    public function registerPayment(User $user, FinancialEntry $entry): bool
    {
        return $this->sameWorkspace($user, $entry) && $this->manages($user);
    }

    public function export(User $user): bool
    {
        return $this->manages($user);
    }

    private function manages(User $user): bool
    {
        return in_array($user->role, [UserRole::Admin, UserRole::Lawyer], true);
    }

    /**
     * Defence in depth: the global scope should have made this impossible,
     * so a mismatch here means something upstream is wrong.
     */
    private function sameWorkspace(User $user, FinancialEntry $entry): bool
    {
        return $user->workspace_id === $entry->workspace_id;
    }
}
