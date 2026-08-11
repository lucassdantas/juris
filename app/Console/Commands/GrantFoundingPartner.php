<?php

namespace App\Console\Commands;

use App\Models\Workspace;
use Illuminate\Console\Command;

/**
 * Concede o período gratuito de piloto — sem painel admin ainda (Fase 8),
 * este é o único jeito de marcar is_founding_partner. Ver
 * WorkspaceBillingStatusCalculator: o founding partner nunca vê tela
 * travada, mesmo com trial vencido ou sem nenhuma assinatura.
 */
class GrantFoundingPartner extends Command
{
    protected $signature = 'workspace:grant-founding-partner {workspace : UUID ou ID do workspace}';

    protected $description = 'Marca um workspace como piloto gratuito (is_founding_partner) — nunca trava por cobrança.';

    public function handle(): int
    {
        $identifier = $this->argument('workspace');

        $workspace = Workspace::query()
            ->where('uuid', $identifier)
            ->orWhere('id', $identifier)
            ->first();

        if ($workspace === null) {
            $this->error("Workspace não encontrado: {$identifier}");

            return self::FAILURE;
        }

        if ($workspace->is_founding_partner) {
            $this->info("{$workspace->name} já é piloto gratuito.");

            return self::SUCCESS;
        }

        $workspace->update(['is_founding_partner' => true]);

        $this->info("{$workspace->name} agora é piloto gratuito (is_founding_partner).");

        return self::SUCCESS;
    }
}
