<?php

namespace App\Enums;

/**
 * O estado de acesso de um membro do time. Nunca gravado — derivado em
 * runtime por TeamMemberStatusCalculator a partir de team_members.user_id e
 * users.email_verified_at/deactivated_at, mesmo raciocínio de PaymentStatus
 * (ADR 001): uma coluna própria dessincronizaria do fato assim que alguém
 * aceitasse um convite ou fosse desativado sem que um job rodasse.
 */
enum TeamMemberStatus: string
{
    case SemAcesso = 'sem_acesso';
    case Pendente = 'pendente';
    case Ativo = 'ativo';
    case Desativado = 'desativado';

    public function label(): string
    {
        return match ($this) {
            self::SemAcesso => 'Sem acesso',
            self::Pendente => 'Convite pendente',
            self::Ativo => 'Ativo',
            self::Desativado => 'Desativado',
        };
    }
}
